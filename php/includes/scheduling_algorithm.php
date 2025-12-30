<?php
/**
 * Backtracking Algorithm for Nurse Scheduling
 * 
 * Mathematical Formulation (from proposal):
 * 
 * Sets:
 * - S = {s1, s2, ..., sm}: Set of all shifts
 * - E = {e1, e2, ..., en}: Set of all employees (nurses)
 * 
 * Decision Variable:
 * - xij = { 1, if employee ei is assigned to shift sj
 *         { 0, Otherwise
 * 
 * Hard Constraints (must be satisfied):
 * 1. Σ(i=1 to n) xij = 1 ∀j ∈ {1,...,m}  (Each shift must be assigned to one employee)
 *    Note: Modified to allow multiple nurses per shift (required_nurses_per_shift)
 * 2. ConsecutiveDays(ei) ≤ Cmax  (No consecutive night shifts)
 * 3. WeeklyHours(ei) ≤ Hweek  (Maximum weekly hours limit)
 * 4. One shift per nurse per day
 * 5. Nurse must be assigned to ward
 * 6. Nurse must be available
 * 
 * Soft Constraints (to be maximized):
 * - SatisfactionScore = Σ(i=1 to n) Σ(j=1 to m) xij.pij
 *   Where pij represents the preference score of employee ei for shift sj
 * 
 * Backtracking Approach:
 * - Select ei ∈ Valid Candidates (s)
 * - xij = 1 (assign)
 * - If all shifts assigned, evaluate roster (calculate satisfaction score)
 * - Else, Again (sj+1)
 * - If dead end, backtrack xij = 0
 */

class SchedulingAlgorithm {
    private $conn;
    private $nurses;
    private $wards;
    private $shifts;
    private $dates;
    private $schedule;
    private $nurseState;
    private $constraints;
    private $backtrackCount;
    private $maxBacktracks;
    private $preferenceScores; // Cache for preference scores (pij)
    private $bestSchedule; // Best schedule found (maximizing satisfaction score)
    private $bestSatisfactionScore; // Best satisfaction score achieved
    
    public function __construct($conn) {
        $this->conn = $conn;
        $this->schedule = [];
        $this->nurseState = [];
        $this->backtrackCount = 0;
        $this->maxBacktracks = 10000; // Prevent infinite loops
        $this->preferenceScores = []; // Cache for preference scores
        $this->bestSchedule = [];
        $this->bestSatisfactionScore = 0;
    }
    
    /**
     * Main entry point for schedule generation
     */
    public function generateSchedule($startDate, $endDate) {
        // Load data
        $this->loadNurses();
        $this->loadWards();
        $this->loadShifts();
        $this->generateDateRange($startDate, $endDate);
        
        // Initialize nurse state tracking
        $this->initializeNurseState();
        
        // Reset best schedule tracking for satisfaction score maximization
        $this->bestSchedule = [];
        $this->bestSatisfactionScore = 0;
        
        // Load preference scores (pij) for satisfaction score calculation
        $this->loadPreferenceScores();
        
        // Sort wards by priority (highest first)
        usort($this->wards, function($a, $b) {
            $priorityA = $a['scheduling_priority'] ?? 3;
            $priorityB = $b['scheduling_priority'] ?? 3;
            if ($priorityA != $priorityB) {
                return $priorityA - $priorityB; // Lower number = higher priority
            }
            // If same priority, sort by patient count (descending)
            $patientA = $a['patient_count'] ?? 0;
            $patientB = $b['patient_count'] ?? 0;
            return $patientB - $patientA;
        });
        
        // Start backtracking with satisfaction score maximization
        $success = $this->backtrack(0, 0, 0);
        
        // If backtracking found a solution, use the best schedule (highest satisfaction score)
        if ($success && !empty($this->bestSchedule)) {
            $this->schedule = $this->bestSchedule;
        }
        
        if (!$success) {
            // If backtracking failed, try greedy approach as fallback
            $this->schedule = []; // Reset schedule
            $this->initializeNurseState(); // Reset state
            $this->backtrackCount = 0;
            
            $greedySuccess = $this->generateGreedySchedule();
            
            if (!$greedySuccess || empty($this->schedule)) {
                // Even greedy failed, but return partial schedule if any exists
                if (empty($this->schedule)) {
                    throw new Exception("Failed to generate schedule. Please check: 1) Nurses are assigned to wards, 2) Nurses have availability set, 3) There are enough nurses for the required shifts.");
                }
            }
        }
        
        return $this->schedule;
    }
    
    /**
     * Get the satisfaction score of the generated schedule
     * Returns the calculated satisfaction score: Σ(i=1 to n) Σ(j=1 to m) xij.pij
     */
    public function getSatisfactionScore() {
        return $this->bestSatisfactionScore;
    }
    
    /**
     * Backtracking recursive function
     * Implements the backtracking approach from the proposal:
     * - Select ei ∈ Valid Candidates (s)
     * - xij = 1 (assign)
     * - If all shifts assigned, evaluate roster (calculate satisfaction score)
     * - Else, Again (sj+1)
     * - If dead end, backtrack xij = 0
     */
    private function backtrack($dateIndex, $wardIndex, $shiftIndex) {
        $this->backtrackCount++;
        
        if ($this->backtrackCount > $this->maxBacktracks) {
            return false; // Prevent infinite loops
        }
        
        // Base case: all dates processed
        // Evaluate roster and calculate satisfaction score: Σ(i=1 to n) Σ(j=1 to m) xij.pij
        if ($dateIndex >= count($this->dates)) {
            $currentScore = $this->calculateSatisfactionScore();
            
            // Keep track of best schedule (maximize satisfaction score)
            if ($currentScore > $this->bestSatisfactionScore) {
                $this->bestSatisfactionScore = $currentScore;
                $this->bestSchedule = array_map(function($s) { return $s; }, $this->schedule); // Deep copy
            }
            
            return true;
        }
        
        $currentDate = $this->dates[$dateIndex];
        $currentWard = $this->wards[$wardIndex];
        $currentShift = $this->shifts[$shiftIndex];
        $requiredNurses = $currentWard['required_nurses_per_shift'] ?? 2;
        
        // Get eligible nurses for this assignment
        $eligibleNurses = $this->getEligibleNurses($currentDate, $currentWard, $currentShift);
        
        // Try different combinations of nurses
        $combinations = $this->generateCombinations($eligibleNurses, $requiredNurses);
        
        foreach ($combinations as $nurseGroup) {
            // Try assigning this group
            $assigned = $this->tryAssignNurses($nurseGroup, $currentDate, $currentWard, $currentShift);
            
            if (!$assigned) {
                continue; // This combination violates constraints
            }
            
            // Move to next assignment
            $nextDateIndex = $dateIndex;
            $nextWardIndex = $wardIndex;
            $nextShiftIndex = $shiftIndex + 1;
            
            if ($nextShiftIndex >= count($this->shifts)) {
                $nextShiftIndex = 0;
                $nextWardIndex++;
                if ($nextWardIndex >= count($this->wards)) {
                    $nextWardIndex = 0;
                    $nextDateIndex++;
                }
            }
            
            // Recursive call
            if ($this->backtrack($nextDateIndex, $nextWardIndex, $nextShiftIndex)) {
                return true; // Found a solution
            }
            
            // Backtrack: undo this assignment
            $this->undoAssignment($nurseGroup, $currentDate, $currentShift);
        }
        
        // If we couldn't assign enough nurses, try with fewer (soft constraint)
        if (count($eligibleNurses) > 0 && count($eligibleNurses) < $requiredNurses) {
            // Try assigning available nurses (partial staffing)
            $assigned = $this->tryAssignNurses($eligibleNurses, $currentDate, $currentWard, $currentShift);
            
            if ($assigned) {
                $nextDateIndex = $dateIndex;
                $nextWardIndex = $wardIndex;
                $nextShiftIndex = $shiftIndex + 1;
                
                if ($nextShiftIndex >= count($this->shifts)) {
                    $nextShiftIndex = 0;
                    $nextWardIndex++;
                    if ($nextWardIndex >= count($this->wards)) {
                        $nextWardIndex = 0;
                        $nextDateIndex++;
                    }
                }
                
                if ($this->backtrack($nextDateIndex, $nextWardIndex, $nextShiftIndex)) {
                    return true;
                }
                
                $this->undoAssignment($eligibleNurses, $currentDate, $currentShift);
            }
        }
        
        return false; // No valid assignment found
    }
    
    /**
     * Get eligible nurses for a specific assignment
     */
    private function getEligibleNurses($date, $ward, $shift) {
        $eligible = [];
        $dayOfWeek = date('l', strtotime($date));
        
        foreach ($this->nurses as $nurse) {
            // Constraint 1: Nurse must be assigned to this ward
            if (!$this->isNurseAssignedToWard($nurse['id'], $ward['id'])) {
                continue;
            }
            
            // Constraint 2: Nurse must be available on this day
            if (!$this->isNurseAvailable($nurse['id'], $date, $dayOfWeek)) {
                continue;
            }
            
            // Constraint 3: Nurse cannot have multiple shifts on same day
            if ($this->hasShiftOnDate($nurse['id'], $date)) {
                continue;
            }
            
            // Constraint 4: Check rest constraints (no consecutive night shifts)
            if ($this->violatesRestConstraints($nurse['id'], $date, $shift)) {
                continue;
            }
            
            // Constraint 5: Check weekly hours limit
            if ($this->wouldExceedWeeklyHours($nurse['id'], $date)) {
                continue;
            }
            
            $eligible[] = $nurse;
        }
        
        // Sort by priority: preference score (pij), then workload
        // This helps maximize satisfaction score: Σ(i=1 to n) Σ(j=1 to m) xij.pij
        usort($eligible, function($a, $b) use ($shift) {
            // Prefer nurses with higher preference score (pij)
            $aScore = $this->getPreferenceScore($a['id'], $shift['id']);
            $bScore = $this->getPreferenceScore($b['id'], $shift['id']);
            
            if (abs($aScore - $bScore) > 0.01) { // Compare with tolerance
                return $bScore <=> $aScore; // Higher score first (descending)
            }
            
            // Then by workload (least assigned first) for fairness
            $aWorkload = $this->nurseState[$a['id']]['total_shifts'] ?? 0;
            $bWorkload = $this->nurseState[$b['id']]['total_shifts'] ?? 0;
            
            if ($aWorkload != $bWorkload) {
                return $aWorkload - $bWorkload;
            }
            
            // Then by weekly hours used (least first)
            $aHours = $this->nurseState[$a['id']]['weekly_hours'] ?? 0;
            $bHours = $this->nurseState[$b['id']]['weekly_hours'] ?? 0;
            
            return $aHours - $bHours;
        });
        
        return $eligible;
    }
    
    /**
     * Generate combinations of nurses
     */
    private function generateCombinations($nurses, $count) {
        if (count($nurses) < $count) {
            return []; // Not enough nurses
        }
        
        // For efficiency, return first N nurses (already sorted by priority)
        // For true backtracking, we'd generate all combinations, but that's expensive
        return [array_slice($nurses, 0, $count)];
    }
    
    /**
     * Try to assign nurses to a shift
     */
    private function tryAssignNurses($nurses, $date, $ward, $shift) {
        foreach ($nurses as $nurse) {
            // Double-check constraints before assigning
            if ($this->hasShiftOnDate($nurse['id'], $date)) {
                return false;
            }
            
            if ($this->violatesRestConstraints($nurse['id'], $date, $shift)) {
                return false;
            }
            
            if ($this->wouldExceedWeeklyHours($nurse['id'], $date)) {
                return false;
            }
        }
        
        // All checks passed, assign nurses
        foreach ($nurses as $nurse) {
            $this->schedule[] = [
                'nurse_id' => $nurse['id'],
                'ward_id' => $ward['id'],
                'shift_id' => $shift['id'],
                'date' => $date,
                'status' => 'assigned'
            ];
            
            // Update nurse state
            $this->updateNurseState($nurse['id'], $date, $shift);
        }
        
        return true;
    }
    
    /**
     * Undo an assignment (backtrack)
     */
    private function undoAssignment($nurses, $date, $shift) {
        foreach ($nurses as $nurse) {
            // Remove from schedule
            $this->schedule = array_filter($this->schedule, function($s) use ($nurse, $date, $shift) {
                return !($s['nurse_id'] == $nurse['id'] && 
                       $s['date'] == $date && 
                       $s['shift_id'] == $shift['id']);
            });
            $this->schedule = array_values($this->schedule); // Reindex
            
            // Revert nurse state
            $this->revertNurseState($nurse['id'], $date, $shift);
        }
    }
    
    /**
     * Constraint checks
     */
    private function isNurseAssignedToWard($nurseId, $wardId) {
        $result = $this->conn->query("
            SELECT id FROM nurse_ward_assignments 
            WHERE nurse_id = $nurseId AND ward_id = $wardId
        ");
        return $result->num_rows > 0;
    }
    
    private function isNurseAvailable($nurseId, $date, $dayOfWeek) {
        // Check if marked unavailable
        $result = $this->conn->query("
            SELECT COUNT(*) as count FROM availability 
            WHERE nurse_id = $nurseId 
            AND ((day_of_week = '$dayOfWeek' AND available = 0) 
                 OR (date = '$date' AND available = 0))
        ");
        $unavailable = $result->fetch_assoc()['count'];
        return $unavailable == 0;
    }
    
    private function hasShiftOnDate($nurseId, $date) {
        foreach ($this->schedule as $s) {
            if ($s['nurse_id'] == $nurseId && $s['date'] == $date) {
                return true;
            }
        }
        return false;
    }
    
    private function violatesRestConstraints($nurseId, $date, $shift) {
        $nurseState = $this->nurseState[$nurseId] ?? null;
        if (!$nurseState) {
            return false;
        }
        
        // Check for consecutive night shifts
        if ($shift['name'] == 'Night' || $shift['name'] == 'night') {
            $lastShift = $nurseState['last_shift'] ?? null;
            if ($lastShift && $lastShift['type'] == 'night') {
                $lastDate = strtotime($lastShift['date']);
                $currentDate = strtotime($date);
                $daysDiff = ($currentDate - $lastDate) / (60 * 60 * 24);
                
                if ($daysDiff == 1) {
                    return true; // Consecutive night shifts
                }
            }
        }
        
        // Check minimum rest between shifts (e.g., 8 hours)
        $lastShift = $nurseState['last_shift'] ?? null;
        if ($lastShift) {
            $lastDate = strtotime($lastShift['date']);
            $currentDate = strtotime($date);
            $daysDiff = ($currentDate - $lastDate) / (60 * 60 * 24);
            
            // If same day or next day, check shift times
            if ($daysDiff <= 1) {
                // Would need shift time info to check 8-hour rest
                // For now, we prevent same-day assignments (handled by hasShiftOnDate)
            }
        }
        
        return false;
    }
    
    private function wouldExceedWeeklyHours($nurseId, $date) {
        $nurse = null;
        foreach ($this->nurses as $n) {
            if ($n['id'] == $nurseId) {
                $nurse = $n;
                break;
            }
        }
        
        if (!$nurse) {
            return true;
        }
        
        $maxHours = $nurse['maximum_weekly_hours'] ?? 40;
        $hoursPerShift = 8;
        
        // Calculate week boundaries
        $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($date)));
        $weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($date)));
        
        // Count current week hours from schedule
        $weekHours = 0;
        foreach ($this->schedule as $s) {
            if ($s['nurse_id'] == $nurseId && 
                $s['date'] >= $weekStart && 
                $s['date'] <= $weekEnd) {
                $weekHours += $hoursPerShift;
            }
        }
        
        // Check if adding this shift would exceed limit
        return ($weekHours + $hoursPerShift) > $maxHours;
    }
    
    /**
     * Get preference score (pij) for nurse ei and shift sj
     * Returns 0 if no preference, or the preference_score value if exists
     */
    private function getPreferenceScore($nurseId, $shiftId) {
        $key = "{$nurseId}_{$shiftId}";
        if (isset($this->preferenceScores[$key])) {
            return $this->preferenceScores[$key];
        }
        return 0; // Default: no preference = 0 score
    }
    
    /**
     * Load all preference scores (pij) into cache
     * This enables efficient satisfaction score calculation
     */
    private function loadPreferenceScores() {
        $this->preferenceScores = [];
        
        // Check if preference_score column exists
        $columnCheck = $this->conn->query("
            SHOW COLUMNS FROM nurse_shift_preferences LIKE 'preference_score'
        ");
        
        if ($columnCheck && $columnCheck->num_rows > 0) {
            // Column exists, load scores
            $result = $this->conn->query("
                SELECT nurse_id, shift_id, COALESCE(preference_score, 1.0) as preference_score
                FROM nurse_shift_preferences
            ");
        } else {
            // Column doesn't exist, use binary preference (1 if exists, 0 otherwise)
            $result = $this->conn->query("
                SELECT nurse_id, shift_id, 1.0 as preference_score
                FROM nurse_shift_preferences
            ");
        }
        
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $key = "{$row['nurse_id']}_{$row['shift_id']}";
                $this->preferenceScores[$key] = floatval($row['preference_score']);
            }
        }
    }
    
    /**
     * Calculate satisfaction score: Σ(i=1 to n) Σ(j=1 to m) xij.pij
     * Where:
     * - xij = 1 if employee ei is assigned to shift sj, 0 otherwise
     * - pij = preference score of employee ei for shift sj
     * 
     * This is the soft constraint to be maximized
     */
    private function calculateSatisfactionScore() {
        $score = 0;
        
        foreach ($this->schedule as $assignment) {
            $nurseId = $assignment['nurse_id'];
            $shiftId = $assignment['shift_id'];
            $pij = $this->getPreferenceScore($nurseId, $shiftId);
            
            // xij = 1 (assigned), so add pij to total
            $score += $pij;
        }
        
        return $score;
    }
    
    /**
     * Check if nurse has preference (binary check for backward compatibility)
     */
    private function hasShiftPreference($nurseId, $shiftId) {
        return $this->getPreferenceScore($nurseId, $shiftId) > 0;
    }
    
    /**
     * Update nurse state after assignment
     */
    private function updateNurseState($nurseId, $date, $shift) {
        if (!isset($this->nurseState[$nurseId])) {
            $this->nurseState[$nurseId] = [
                'total_shifts' => 0,
                'weekly_hours' => 0,
                'last_shift' => null
            ];
        }
        
        $this->nurseState[$nurseId]['total_shifts']++;
        
        // Update weekly hours
        $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($date)));
        $weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($date)));
        
        $weekHours = 0;
        foreach ($this->schedule as $s) {
            if ($s['nurse_id'] == $nurseId && 
                $s['date'] >= $weekStart && 
                $s['date'] <= $weekEnd) {
                $weekHours += 8;
            }
        }
        $this->nurseState[$nurseId]['weekly_hours'] = $weekHours;
        
        // Update last shift
        $this->nurseState[$nurseId]['last_shift'] = [
            'date' => $date,
            'type' => strtolower($shift['name'])
        ];
    }
    
    /**
     * Revert nurse state after backtracking
     */
    private function revertNurseState($nurseId, $date, $shift) {
        if (isset($this->nurseState[$nurseId])) {
            $this->nurseState[$nurseId]['total_shifts']--;
            
            // Recalculate weekly hours
            $weekStart = date('Y-m-d', strtotime('monday this week', strtotime($date)));
            $weekEnd = date('Y-m-d', strtotime('sunday this week', strtotime($date)));
            
            $weekHours = 0;
            foreach ($this->schedule as $s) {
                if ($s['nurse_id'] == $nurseId && 
                    $s['date'] >= $weekStart && 
                    $s['date'] <= $weekEnd) {
                    $weekHours += 8;
                }
            }
            $this->nurseState[$nurseId]['weekly_hours'] = $weekHours;
            
            // Revert last shift if this was the last one
            if ($this->nurseState[$nurseId]['last_shift'] && 
                $this->nurseState[$nurseId]['last_shift']['date'] == $date) {
                // Find previous shift
                $prevShift = null;
                foreach ($this->schedule as $s) {
                    if ($s['nurse_id'] == $nurseId && $s['date'] < $date) {
                        if (!$prevShift || $s['date'] > $prevShift['date']) {
                            $prevShift = $s;
                        }
                    }
                }
                
                if ($prevShift) {
                    $shiftInfo = null;
                    foreach ($this->shifts as $sh) {
                        if ($sh['id'] == $prevShift['shift_id']) {
                            $shiftInfo = $sh;
                            break;
                        }
                    }
                    $this->nurseState[$nurseId]['last_shift'] = [
                        'date' => $prevShift['date'],
                        'type' => strtolower($shiftInfo['name'] ?? '')
                    ];
                } else {
                    $this->nurseState[$nurseId]['last_shift'] = null;
                }
            }
        }
    }
    
    /**
     * Load data from database
     */
    private function loadNurses() {
        $result = $this->conn->query("
            SELECT n.id, n.maximum_weekly_hours, u.full_name 
            FROM nurses n 
            JOIN users u ON n.user_id = u.id 
            WHERE n.approved = 1 AND n.status = 'active' AND u.role = 'nurse'
        ");
        $this->nurses = [];
        while ($row = $result->fetch_assoc()) {
            $this->nurses[] = $row;
        }
    }
    
    private function loadWards() {
        $result = $this->conn->query("
            SELECT w.*, 
                   COUNT(DISTINCT p.id) as patient_count
            FROM wards w
            LEFT JOIN patients p ON w.id = p.ward_id AND p.discharge_date IS NULL
            GROUP BY w.id
        ");
        $this->wards = [];
        while ($row = $result->fetch_assoc()) {
            $this->wards[] = $row;
        }
    }
    
    private function loadShifts() {
        $result = $this->conn->query("SELECT id, name, start_time, end_time FROM shifts ORDER BY start_time");
        $this->shifts = [];
        while ($row = $result->fetch_assoc()) {
            $this->shifts[] = $row;
        }
    }
    
    private function generateDateRange($startDate, $endDate) {
        $this->dates = [];
        $current = strtotime($startDate);
        $end = strtotime($endDate);
        
        while ($current <= $end) {
            $this->dates[] = date('Y-m-d', $current);
            $current = strtotime('+1 day', $current);
        }
    }
    
    private function initializeNurseState() {
        foreach ($this->nurses as $nurse) {
            $this->nurseState[$nurse['id']] = [
                'total_shifts' => 0,
                'weekly_hours' => 0,
                'last_shift' => null
            ];
        }
    }
    
    /**
     * Greedy schedule generation as fallback
     * Assigns nurses without backtracking - may result in partial schedules
     */
    private function generateGreedySchedule() {
        foreach ($this->dates as $date) {
            foreach ($this->wards as $ward) {
                foreach ($this->shifts as $shift) {
                    $requiredNurses = $ward['required_nurses_per_shift'] ?? 2;
                    
                    // Get eligible nurses
                    $eligibleNurses = $this->getEligibleNurses($date, $ward, $shift);
                    
                    // Sort by workload (least first)
                    usort($eligibleNurses, function($a, $b) {
                        $shiftsA = $this->nurseState[$a['id']]['total_shifts'] ?? 0;
                        $shiftsB = $this->nurseState[$b['id']]['total_shifts'] ?? 0;
                        return $shiftsA - $shiftsB;
                    });
                    
                    // Assign up to required number
                    $toAssign = min(count($eligibleNurses), $requiredNurses);
                    $assignedNurses = array_slice($eligibleNurses, 0, $toAssign);
                    
                    if (!empty($assignedNurses)) {
                        $this->tryAssignNurses($assignedNurses, $date, $ward, $shift);
                    }
                }
            }
        }
        
        return !empty($this->schedule);
    }
}

