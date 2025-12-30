-- Database Updates for Nurse Requests (Time-off and Shift Swaps)
-- Run this SQL to add tables for time-off requests and shift swap requests

-- ============================================
-- TIME-OFF REQUESTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS timeoff_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nurse_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    admin_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    INDEX idx_timeoff_nurse (nurse_id),
    INDEX idx_timeoff_status (status),
    INDEX idx_timeoff_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SHIFT SWAP REQUESTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS shift_swap_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    requester_nurse_id INT NOT NULL,
    target_nurse_id INT NULL, -- NULL if open request (anyone can accept)
    schedule_id INT NOT NULL, -- The shift to swap
    requested_schedule_id INT NULL, -- The shift to swap with (if target nurse specified)
    reason TEXT,
    status ENUM('pending', 'accepted', 'rejected', 'cancelled', 'expired') DEFAULT 'pending',
    admin_notes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    expires_at DATETIME NULL, -- Auto-expire after certain days
    FOREIGN KEY (requester_nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (target_nurse_id) REFERENCES nurses(id) ON DELETE SET NULL,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE CASCADE,
    FOREIGN KEY (requested_schedule_id) REFERENCES schedules(id) ON DELETE SET NULL,
    INDEX idx_swap_requester (requester_nurse_id),
    INDEX idx_swap_target (target_nurse_id),
    INDEX idx_swap_status (status),
    INDEX idx_swap_schedule (schedule_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- SHIFT SWAP RESPONSES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS shift_swap_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    swap_request_id INT NOT NULL,
    responding_nurse_id INT NOT NULL,
    proposed_schedule_id INT NULL, -- The shift they're offering in return
    message TEXT,
    status ENUM('pending', 'accepted', 'rejected', 'cancelled') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (swap_request_id) REFERENCES shift_swap_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (responding_nurse_id) REFERENCES nurses(id) ON DELETE CASCADE,
    FOREIGN KEY (proposed_schedule_id) REFERENCES schedules(id) ON DELETE SET NULL,
    INDEX idx_response_swap (swap_request_id),
    INDEX idx_response_nurse (responding_nurse_id),
    INDEX idx_response_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

