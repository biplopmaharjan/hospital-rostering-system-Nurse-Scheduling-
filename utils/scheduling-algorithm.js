/**
 * Backtracking algorithm for nurse scheduling
 * 
 * Constraints:
 * 1. Each ward must have the required number of nurses per shift
 * 2. A nurse cannot work multiple shifts on the same day
 * 3. A nurse should not work consecutive night shifts (if possible)
 * 4. Distribute workload evenly among nurses
 */

function generateSchedule(nurses, wards, startDate, endDate, nursesPerShift, existingSchedules = []) {
  const start = new Date(startDate);
  const end = new Date(endDate);
  const shifts = ['morning', 'afternoon', 'night'];
  const schedule = [];
  
  // Create date range
  const dates = [];
  for (let d = new Date(start); d <= end; d.setDate(d.getDate() + 1)) {
    dates.push(new Date(d).toISOString().split('T')[0]);
  }

  // Track nurse assignments
  const nurseAssignments = {};
  nurses.forEach(nurse => {
    nurseAssignments[nurse.id] = {
      totalShifts: 0,
      nightShifts: 0,
      lastShiftDate: null,
      lastShiftType: null
    };
  });

  // Track existing assignments
  const existingMap = {};
  existingSchedules.forEach(s => {
    const key = `${s.nurse_id}-${s.shift_date}-${s.shift_type}`;
    existingMap[key] = true;
  });

  // Backtracking function
  function backtrack(dateIndex, wardIndex, shiftIndex) {
    // Base case: all dates, wards, and shifts are assigned
    if (dateIndex >= dates.length) {
      return true;
    }

    const currentDate = dates[dateIndex];
    const currentWard = wards[wardIndex];
    const currentShift = shifts[shiftIndex];

    // Try to assign nurses to this shift
    const assignedNurses = [];
    const availableNurses = nurses.filter(nurse => {
      // Check if nurse is already assigned to a shift on this date
      const hasShiftToday = schedule.some(s => 
        s.nurse_id === nurse.id && 
        s.shift_date === currentDate
      );

      // Check if this would be a consecutive night shift
      const nurseState = nurseAssignments[nurse.id];
      const isConsecutiveNight = 
        currentShift === 'night' &&
        nurseState.lastShiftType === 'night' &&
        nurseState.lastShiftDate === dates[dateIndex - 1];

      return !hasShiftToday && !isConsecutiveNight;
    });

    // Sort nurses by workload (least assigned first)
    availableNurses.sort((a, b) => {
      const aState = nurseAssignments[a.id];
      const bState = nurseAssignments[b.id];
      
      if (aState.totalShifts !== bState.totalShifts) {
        return aState.totalShifts - bState.totalShifts;
      }
      return aState.nightShifts - bState.nightShifts;
    });

    // Try to assign required number of nurses
    for (let i = 0; i < Math.min(nursesPerShift, availableNurses.length); i++) {
      const nurse = availableNurses[i];
      const key = `${nurse.id}-${currentDate}-${currentShift}`;
      
      // Skip if already exists
      if (existingMap[key]) {
        continue;
      }

      assignedNurses.push(nurse);
      
      // Update nurse state
      const nurseState = nurseAssignments[nurse.id];
      nurseState.totalShifts++;
      if (currentShift === 'night') {
        nurseState.nightShifts++;
      }
      nurseState.lastShiftDate = currentDate;
      nurseState.lastShiftType = currentShift;

      // Add to schedule
      schedule.push({
        nurse_id: nurse.id,
        ward_id: currentWard.id,
        shift_date: currentDate,
        shift_type: currentShift
      });
    }

    // If we couldn't assign enough nurses, backtrack
    if (assignedNurses.length < nursesPerShift) {
      // Rollback assignments
      assignedNurses.forEach(nurse => {
        const nurseState = nurseAssignments[nurse.id];
        nurseState.totalShifts--;
        if (currentShift === 'night') {
          nurseState.nightShifts--;
        }
        if (nurseState.lastShiftDate === currentDate && nurseState.lastShiftType === currentShift) {
          nurseState.lastShiftDate = null;
          nurseState.lastShiftType = null;
        }
        schedule.pop();
      });
      return false;
    }

    // Move to next shift/ward/date
    let nextShiftIndex = shiftIndex + 1;
    let nextWardIndex = wardIndex;
    let nextDateIndex = dateIndex;

    if (nextShiftIndex >= shifts.length) {
      nextShiftIndex = 0;
      nextWardIndex++;
      if (nextWardIndex >= wards.length) {
        nextWardIndex = 0;
        nextDateIndex++;
      }
    }

    // Recursive call
    if (backtrack(nextDateIndex, nextWardIndex, nextShiftIndex)) {
      return true;
    }

    // Backtrack: remove assignments
    assignedNurses.forEach(nurse => {
      const nurseState = nurseAssignments[nurse.id];
      nurseState.totalShifts--;
      if (currentShift === 'night') {
        nurseState.nightShifts--;
      }
      if (nurseState.lastShiftDate === currentDate && nurseState.lastShiftType === currentShift) {
        nurseState.lastShiftDate = null;
        nurseState.lastShiftType = null;
      }
      schedule.pop();
    });

    return false;
  }

  // Start backtracking
  const success = backtrack(0, 0, 0);

  if (!success) {
    // If backtracking failed, try a simpler greedy approach
    return generateGreedySchedule(nurses, wards, dates, nursesPerShift);
  }

  return schedule;
}

/**
 * Fallback greedy algorithm if backtracking fails
 */
function generateGreedySchedule(nurses, wards, dates, nursesPerShift) {
  const schedule = [];
  const nurseWorkload = {};
  nurses.forEach(nurse => {
    nurseWorkload[nurse.id] = 0;
  });

  dates.forEach(date => {
    wards.forEach(ward => {
      ['morning', 'afternoon', 'night'].forEach(shiftType => {
        // Get nurses not assigned today, sorted by workload
        const availableNurses = nurses
          .filter(nurse => {
            return !schedule.some(s => 
              s.nurse_id === nurse.id && 
              s.shift_date === date
            );
          })
          .sort((a, b) => nurseWorkload[a.id] - nurseWorkload[b.id]);

        // Assign required number of nurses
        for (let i = 0; i < Math.min(nursesPerShift, availableNurses.length); i++) {
          const nurse = availableNurses[i];
          schedule.push({
            nurse_id: nurse.id,
            ward_id: ward.id,
            shift_date: date,
            shift_type: shiftType
          });
          nurseWorkload[nurse.id]++;
        }
      });
    });
  });

  return schedule;
}

module.exports = { generateSchedule };

