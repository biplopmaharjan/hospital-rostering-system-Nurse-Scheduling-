<?php
/**
 * Conflict Detection System
 * Detects and analyzes scheduling conflicts, violations, and issues
 */

class ConflictDetector {
    private $conn;
    private $startDate;
    private $endDate;
    private $conflicts;
    
    public function __construct($conn, $startDate, $endDate) {
        $this->conn = $conn;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->conflicts = [
            'unfilled_shifts' => [],
            'constraint_violations' => [],
            'warnings' => []
        ];
    }
    
    /**
     * Detect all conflicts in the schedule
     */
    public function detectAll() {
        $this->detectUnfilledShifts();
        $this->detectConstraintViolations();
        $this->detectWarnings();
        return $this->conflicts;
    }
    
    /**
     * Detect unfilled shifts (understaffed)
     */
    private function detectUnfilledShifts() {
        // Generate date range in PHP (more reliable)
        $dates = [];
        $current = strtotime($this->startDate);
        $end = strtotime($this->endDate);
        
        while ($current <= $end) {
            $dates[] = date('Y-m-d', $current);
            $current = strtotime('+1 day', $current);
        }
        
        // Get all wards and shifts
        $wards = [];
        $wardsResult = $this->conn->query("SELECT id, name, required_nurses_per_shift FROM wards");
        while ($row = $wardsResult->fetch_assoc()) {
            $wards[] = $row;
        }
        
        $shifts = [];
        $shiftsResult = $this->conn->query("SELECT id, name FROM shifts");
        while ($row = $shiftsResult->fetch_assoc()) {
            $shifts[] = $row;
        }
        
        // Check each combination
        foreach ($dates as $date) {
            foreach ($wards as $ward) {
                foreach ($shifts as $shift) {
                    // Count assigned nurses
                    $ward_id = intval($ward['id']);
                    $shift_id = intval($shift['id']);
                    $assigned = $this->conn->query("
                        SELECT COUNT(*) as count
                        FROM schedules s
                        WHERE s.ward_id = $ward_id
                        AND s.shift_id = $shift_id
                        AND s.date = '$date'
                        AND (s.status IS NULL OR s.status != 'cancelled')
                    ")->fetch_assoc()['count'];
                    
                    $requiredCount = intval($ward['required_nurses_per_shift']);
                    
                    if ($assigned < $requiredCount) {
                        $shortage = $requiredCount - $assigned;
                        
                        // Find reasons why shift is unfilled
                        $shiftData = [
                            'ward_id' => $ward_id,
                            'ward_name' => $ward['name'],
                            'shift_id' => $shift_id,
                            'shift_name' => $shift['name'],
                            'date' => $date,
                            'required_nurses_per_shift' => $requiredCount
                        ];
                        $reasons = $this->getUnfilledReasons($shiftData);
                        
                        $this->conflicts['unfilled_shifts'][] = [
                            'ward_id' => $ward_id,
                            'ward_name' => $ward['name'],
                            'shift_id' => $shift_id,
                            'shift_name' => $shift['name'],
                            'date' => $date,
                            'required' => $requiredCount,
                            'assigned' => $assigned,
                            'shortage' => $shortage,
                            'reasons' => $reasons,
                            'severity' => $shortage >= $requiredCount ? 'critical' : ($shortage >= $requiredCount / 2 ? 'high' : 'medium')
                        ];
                    }
                }
            }
        }
    }
    
    /**
     * Get reasons why a shift is unfilled
     */
    private function getUnfilledReasons($shift) {
        $reasons = [];
        
        // Get eligible nurses for this shift
        $eligibleNurses = $this->getEligibleNursesForShift($shift);
        $availableCount = count($eligibleNurses);
        
        if ($availableCount == 0) {
            $reasons[] = "No eligible nurses available";
            
            // Check specific reasons
            $nursesAssignedToWard = $this->conn->query("
                SELECT COUNT(DISTINCT n.id) as count
                FROM nurses n
                JOIN users u ON n.user_id = u.id
                JOIN nurse_ward_assignments nwa ON n.id = nwa.nurse_id
                WHERE nwa.ward_id = {$shift['ward_id']}
                AND n.approved = 1 AND n.status = 'active'
            ")->fetch_assoc()['count'];
            
            if ($nursesAssignedToWard == 0) {
                $reasons[] = "No nurses assigned to this ward";
            } else {
                // Check why nurses are not available
                $dayOfWeek = date('l', strtotime($shift['date']));
                
                $unavailableReasons = [];
                $nursesResult = $this->conn->query("
                    SELECT n.id, u.full_name
                    FROM nurses n
                    JOIN users u ON n.user_id = u.id
                    JOIN nurse_ward_assignments nwa ON n.id = nwa.nurse_id
                    WHERE nwa.ward_id = {$shift['ward_id']}
                    AND n.approved = 1 AND n.status = 'active'
                ");
                
                while ($nurse = $nursesResult->fetch_assoc()) {
                    $nurseReasons = [];
                    
                    // Check if already assigned today
                    $hasShift = $this->conn->query("
                        SELECT id FROM schedules
                        WHERE nurse_id = {$nurse['id']}
                        AND date = '{$shift['date']}'
                    ")->num_rows > 0;
                    
                    if ($hasShift) {
                        $nurseReasons[] = "Already assigned to another shift today";
                    }
                    
                    // Check availability
                    $unavailable = $this->conn->query("
                        SELECT COUNT(*) as count FROM availability
                        WHERE nurse_id = {$nurse['id']}
                        AND ((day_of_week = '$dayOfWeek' AND available = 0)
                             OR (date = '{$shift['date']}' AND available = 0))
                    ")->fetch_assoc()['count'];
                    
                    if ($unavailable > 0) {
                        $nurseReasons[] = "Marked unavailable";
                    }
                    
                    // Check weekly hours
                    $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($shift['date'])));
                    $weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($shift['date'])));
                    $weekHours = $this->conn->query("
                        SELECT COUNT(*) * 8 as hours
                        FROM schedules
                        WHERE nurse_id = {$nurse['id']}
                        AND date >= '$weekStart' AND date <= '$weekEnd'
                    ")->fetch_assoc()['hours'];
                    
                    $maxHours = $this->conn->query("
                        SELECT maximum_weekly_hours FROM nurses WHERE id = {$nurse['id']}
                    ")->fetch_assoc()['maximum_weekly_hours'] ?? 40;
                    
                    if ($weekHours + 8 > $maxHours) {
                        $nurseReasons[] = "Would exceed weekly hours limit ($weekHours/$maxHours)";
                    }
                    
                    if (!empty($nurseReasons)) {
                        $unavailableReasons[] = $nurse['full_name'] . ": " . implode(", ", $nurseReasons);
                    }
                }
                
                if (!empty($unavailableReasons)) {
                    $reasons[] = "Nurses unavailable: " . implode("; ", array_slice($unavailableReasons, 0, 3));
                }
            }
        } else {
            $reasons[] = "Only $availableCount eligible nurse(s) available (need {$shift['required_nurses_per_shift']})";
        }
        
        return $reasons;
    }
    
    /**
     * Get eligible nurses for a shift (without assigning)
     */
    private function getEligibleNursesForShift($shift) {
        $eligible = [];
        $dayOfWeek = date('l', strtotime($shift['date']));
        
        $nurses = $this->conn->query("
            SELECT n.id, n.maximum_weekly_hours, u.full_name
            FROM nurses n
            JOIN users u ON n.user_id = u.id
            JOIN nurse_ward_assignments nwa ON n.id = nwa.nurse_id
            WHERE nwa.ward_id = {$shift['ward_id']}
            AND n.approved = 1 AND n.status = 'active'
        ");
        
        while ($nurse = $nurses->fetch_assoc()) {
            // Check if already assigned today
            $hasShift = $this->conn->query("
                SELECT id FROM schedules
                WHERE nurse_id = {$nurse['id']}
                AND date = '{$shift['date']}'
            ")->num_rows > 0;
            
            if ($hasShift) continue;
            
            // Check availability
            $unavailable = $this->conn->query("
                SELECT COUNT(*) as count FROM availability
                WHERE nurse_id = {$nurse['id']}
                AND ((day_of_week = '$dayOfWeek' AND available = 0)
                     OR (date = '{$shift['date']}' AND available = 0))
            ")->fetch_assoc()['count'];
            
            if ($unavailable > 0) continue;
            
            // Check weekly hours
            $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($shift['date'])));
            $weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($shift['date'])));
            $weekHours = $this->conn->query("
                SELECT COUNT(*) * 8 as hours
                FROM schedules
                WHERE nurse_id = {$nurse['id']}
                AND date >= '$weekStart' AND date <= '$weekEnd'
            ")->fetch_assoc()['hours'];
            
            $maxHours = $nurse['maximum_weekly_hours'] ?? 40;
            if ($weekHours + 8 > $maxHours) continue;
            
            $eligible[] = $nurse;
        }
        
        return $eligible;
    }
    
    /**
     * Detect constraint violations
     */
    private function detectConstraintViolations() {
        // 1. Double shifts (same nurse, same day)
        $doubleShifts = $this->conn->query("
            SELECT s.nurse_id, s.date, COUNT(*) as shift_count,
                   GROUP_CONCAT(sh.name) as shifts,
                   u.full_name as nurse_name
            FROM schedules s
            JOIN nurses n ON s.nurse_id = n.id
            JOIN users u ON n.user_id = u.id
            JOIN shifts sh ON s.shift_id = sh.id
            WHERE s.date BETWEEN '{$this->startDate}' AND '{$this->endDate}'
            AND s.status != 'cancelled'
            GROUP BY s.nurse_id, s.date
            HAVING shift_count > 1
        ");
        
        while ($violation = $doubleShifts->fetch_assoc()) {
            $this->conflicts['constraint_violations'][] = [
                'type' => 'double_shift',
                'severity' => 'critical',
                'nurse_id' => $violation['nurse_id'],
                'nurse_name' => $violation['nurse_name'],
                'date' => $violation['date'],
                'shifts' => $violation['shifts'],
                'description' => "Nurse has multiple shifts on the same day",
                'reason' => "Constraint violation: One shift per nurse per day"
            ];
        }
        
        // 2. Wrong ward assignments
        $wrongWards = $this->conn->query("
            SELECT s.id, s.nurse_id, s.ward_id, s.date,
                   u.full_name as nurse_name,
                   w.name as ward_name
            FROM schedules s
            JOIN nurses n ON s.nurse_id = n.id
            JOIN users u ON n.user_id = u.id
            JOIN wards w ON s.ward_id = w.id
            LEFT JOIN nurse_ward_assignments nwa 
                ON s.nurse_id = nwa.nurse_id AND s.ward_id = nwa.ward_id
            WHERE s.date BETWEEN '{$this->startDate}' AND '{$this->endDate}'
            AND s.status != 'cancelled'
            AND nwa.id IS NULL
        ");
        
        while ($violation = $wrongWards->fetch_assoc()) {
            $this->conflicts['constraint_violations'][] = [
                'type' => 'wrong_ward_assignment',
                'severity' => 'high',
                'schedule_id' => $violation['id'],
                'nurse_id' => $violation['nurse_id'],
                'nurse_name' => $violation['nurse_name'],
                'ward_id' => $violation['ward_id'],
                'ward_name' => $violation['ward_name'],
                'date' => $violation['date'],
                'description' => "Nurse assigned to ward they're not eligible for",
                'reason' => "Nurse not assigned to this ward in nurse_ward_assignments"
            ];
        }
        
        // 3. Weekly hours exceeded
        $hoursExceeded = $this->conn->query("
            SELECT n.id, u.full_name, n.maximum_weekly_hours,
                   COUNT(s.id) * 8 as hours_this_week,
                   MIN(s.date) as week_start,
                   MAX(s.date) as week_end
            FROM nurses n
            JOIN users u ON n.user_id = u.id
            JOIN schedules s ON n.id = s.nurse_id
            WHERE s.date BETWEEN '{$this->startDate}' AND '{$this->endDate}'
            AND s.status != 'cancelled'
            GROUP BY n.id, 
                     YEARWEEK(s.date, 1)
            HAVING hours_this_week > n.maximum_weekly_hours
        ");
        
        while ($violation = $hoursExceeded->fetch_assoc()) {
            $this->conflicts['constraint_violations'][] = [
                'type' => 'hours_exceeded',
                'severity' => 'high',
                'nurse_id' => $violation['id'],
                'nurse_name' => $violation['full_name'],
                'maximum_hours' => $violation['maximum_weekly_hours'],
                'actual_hours' => $violation['hours_this_week'],
                'week_start' => $violation['week_start'],
                'week_end' => $violation['week_end'],
                'description' => "Nurse exceeds maximum weekly hours",
                'reason' => "Scheduled {$violation['hours_this_week']} hours, limit is {$violation['maximum_weekly_hours']}"
            ];
        }
        
        // 4. Consecutive night shifts
        $consecutiveNights = $this->conn->query("
            SELECT s1.nurse_id, s1.date as night1_date, s2.date as night2_date,
                   u.full_name as nurse_name
            FROM schedules s1
            JOIN schedules s2 ON s1.nurse_id = s2.nurse_id
            JOIN shifts sh1 ON s1.shift_id = sh1.id
            JOIN shifts sh2 ON s2.shift_id = sh2.id
            JOIN nurses n ON s1.nurse_id = n.id
            JOIN users u ON n.user_id = u.id
            WHERE LOWER(sh1.name) LIKE '%night%'
            AND LOWER(sh2.name) LIKE '%night%'
            AND s2.date = DATE_ADD(s1.date, INTERVAL 1 DAY)
            AND s1.date BETWEEN '{$this->startDate}' AND '{$this->endDate}'
            AND s1.status != 'cancelled'
            AND s2.status != 'cancelled'
        ");
        
        while ($violation = $consecutiveNights->fetch_assoc()) {
            $this->conflicts['constraint_violations'][] = [
                'type' => 'consecutive_nights',
                'severity' => 'medium',
                'nurse_id' => $violation['nurse_id'],
                'nurse_name' => $violation['nurse_name'],
                'date1' => $violation['night1_date'],
                'date2' => $violation['night2_date'],
                'description' => "Nurse has consecutive night shifts",
                'reason' => "Rest constraint violation: No consecutive night shifts allowed"
            ];
        }
    }
    
    /**
     * Detect warnings (soft issues)
     */
    private function detectWarnings() {
        // Nurses with very high workload
        $highWorkload = $this->conn->query("
            SELECT n.id, u.full_name, COUNT(s.id) as total_shifts,
                   COUNT(s.id) * 8 as total_hours
            FROM nurses n
            JOIN users u ON n.user_id = u.id
            LEFT JOIN schedules s ON n.id = s.nurse_id
                AND s.date BETWEEN '{$this->startDate}' AND '{$this->endDate}'
                AND s.status != 'cancelled'
            WHERE n.approved = 1 AND n.status = 'active'
            GROUP BY n.id
            HAVING total_shifts > 20
        ");
        
        while ($warning = $highWorkload->fetch_assoc()) {
            $this->conflicts['warnings'][] = [
                'type' => 'high_workload',
                'nurse_id' => $warning['id'],
                'nurse_name' => $warning['full_name'],
                'total_shifts' => $warning['total_shifts'],
                'total_hours' => $warning['total_hours'],
                'description' => "Nurse has very high workload",
                'reason' => "{$warning['total_shifts']} shifts ({$warning['total_hours']} hours) in date range"
            ];
        }
        
        // Wards with consistently understaffed shifts
        $consistentlyUnderstaffed = $this->conn->query("
            SELECT w.id, w.name, COUNT(*) as understaffed_count
            FROM (
                SELECT s.ward_id, s.shift_id, s.date,
                       COUNT(s.id) as assigned,
                       w.required_nurses_per_shift as required
                FROM schedules s
                JOIN wards w ON s.ward_id = w.id
                WHERE s.date BETWEEN '{$this->startDate}' AND '{$this->endDate}'
                AND s.status != 'cancelled'
                GROUP BY s.ward_id, s.shift_id, s.date
                HAVING assigned < required
            ) as understaffed
            JOIN wards w ON understaffed.ward_id = w.id
            GROUP BY w.id
            HAVING understaffed_count >= 5
        ");
        
        while ($warning = $consistentlyUnderstaffed->fetch_assoc()) {
            $this->conflicts['warnings'][] = [
                'type' => 'consistently_understaffed',
                'ward_id' => $warning['id'],
                'ward_name' => $warning['name'],
                'understaffed_count' => $warning['understaffed_count'],
                'description' => "Ward has many understaffed shifts",
                'reason' => "{$warning['understaffed_count']} shifts understaffed in date range"
            ];
        }
    }
    
    /**
     * Get summary statistics
     */
    public function getSummary() {
        return [
            'total_unfilled' => count($this->conflicts['unfilled_shifts']),
            'total_violations' => count($this->conflicts['constraint_violations']),
            'total_warnings' => count($this->conflicts['warnings']),
            'critical_issues' => count(array_filter($this->conflicts['constraint_violations'], function($v) {
                return $v['severity'] === 'critical';
            })) + count(array_filter($this->conflicts['unfilled_shifts'], function($u) {
                return $u['severity'] === 'critical';
            }))
        ];
    }
}

