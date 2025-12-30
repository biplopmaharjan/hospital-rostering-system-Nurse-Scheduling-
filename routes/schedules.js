const express = require('express');
const { body, validationResult } = require('express-validator');
const db = require('../config/database');
const { authenticateToken, requireRole } = require('../middleware/auth');
const { generateSchedule } = require('../utils/scheduling-algorithm');

const router = express.Router();

// All schedule routes require authentication
router.use(authenticateToken);

// Get all schedules
router.get('/', (req, res) => {
  const query = `
    SELECT s.*, 
           u.full_name as nurse_name, 
           w.name as ward_name
    FROM schedules s
    JOIN users u ON s.nurse_id = u.id
    JOIN wards w ON s.ward_id = w.id
    ORDER BY s.shift_date DESC, s.shift_type
  `;
  
  db.all(query, (err, schedules) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    res.json({ schedules });
  });
});

// Get schedules by date range
router.get('/range', (req, res) => {
  const { startDate, endDate } = req.query;
  
  if (!startDate || !endDate) {
    return res.status(400).json({ error: 'Start date and end date are required' });
  }

  const query = `
    SELECT s.*, 
           u.full_name as nurse_name, 
           w.name as ward_name
    FROM schedules s
    JOIN users u ON s.nurse_id = u.id
    JOIN wards w ON s.ward_id = w.id
    WHERE s.shift_date BETWEEN ? AND ?
    ORDER BY s.shift_date, s.shift_type
  `;
  
  db.all(query, [startDate, endDate], (err, schedules) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    res.json({ schedules });
  });
});

// Get nurse's own schedule
router.get('/my-schedule', (req, res) => {
  const query = `
    SELECT s.*, w.name as ward_name
    FROM schedules s
    JOIN wards w ON s.ward_id = w.id
    WHERE s.nurse_id = ?
    ORDER BY s.shift_date DESC, s.shift_type
  `;
  
  db.all(query, [req.user.id], (err, schedules) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    res.json({ schedules });
  });
});

// Generate automatic schedule (Admin only)
router.post('/generate', requireRole('admin'), [
  body('startDate').isISO8601().withMessage('Valid start date is required'),
  body('endDate').isISO8601().withMessage('Valid end date is required'),
  body('nursesPerShift').isInt({ min: 1 }).withMessage('Nurses per shift must be at least 1')
], async (req, res) => {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).json({ errors: errors.array() });
  }

  const { startDate, endDate, nursesPerShift } = req.body;

  try {
    // Get all nurses
    const nurses = await new Promise((resolve, reject) => {
      db.all('SELECT id, full_name FROM users WHERE role = ?', ['nurse'], (err, rows) => {
        if (err) reject(err);
        else resolve(rows);
      });
    });

    if (nurses.length === 0) {
      return res.status(400).json({ error: 'No nurses available for scheduling' });
    }

    // Get all wards
    const wards = await new Promise((resolve, reject) => {
      db.all('SELECT id, name FROM wards', [], (err, rows) => {
        if (err) reject(err);
        else resolve(rows);
      });
    });

    if (wards.length === 0) {
      return res.status(400).json({ error: 'No wards available' });
    }

    // Get existing schedules for the date range
    const existingSchedules = await new Promise((resolve, reject) => {
      db.all(
        'SELECT * FROM schedules WHERE shift_date BETWEEN ? AND ?',
        [startDate, endDate],
        (err, rows) => {
          if (err) reject(err);
          else resolve(rows);
        }
      );
    });

    // Generate schedule using backtracking algorithm
    const schedule = generateSchedule(
      nurses,
      wards,
      startDate,
      endDate,
      nursesPerShift,
      existingSchedules
    );

    if (!schedule || schedule.length === 0) {
      return res.status(400).json({ error: 'Could not generate valid schedule. Try adjusting parameters.' });
    }

    // Clear existing schedules for the date range
    db.run('DELETE FROM schedules WHERE shift_date BETWEEN ? AND ?', [startDate, endDate], (err) => {
      if (err) {
        return res.status(500).json({ error: 'Failed to clear existing schedules' });
      }

      // Insert new schedules
      const stmt = db.prepare('INSERT INTO schedules (nurse_id, ward_id, shift_date, shift_type) VALUES (?, ?, ?, ?)');
      
      schedule.forEach((assignment) => {
        stmt.run(assignment.nurse_id, assignment.ward_id, assignment.shift_date, assignment.shift_type);
      });

      stmt.finalize((err) => {
        if (err) {
          return res.status(500).json({ error: 'Failed to save schedule' });
        }
        res.json({
          message: 'Schedule generated successfully',
          scheduleCount: schedule.length
        });
      });
    });
  } catch (error) {
    console.error('Schedule generation error:', error);
    res.status(500).json({ error: 'Failed to generate schedule' });
  }
});

// Create manual schedule assignment (Admin only)
router.post('/', requireRole('admin'), [
  body('nurse_id').isInt().withMessage('Valid nurse ID is required'),
  body('ward_id').isInt().withMessage('Valid ward ID is required'),
  body('shift_date').isISO8601().withMessage('Valid date is required'),
  body('shift_type').isIn(['morning', 'afternoon', 'night']).withMessage('Valid shift type is required')
], (req, res) => {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).json({ errors: errors.array() });
  }

  const { nurse_id, ward_id, shift_date, shift_type } = req.body;

  db.run(
    'INSERT INTO schedules (nurse_id, ward_id, shift_date, shift_type) VALUES (?, ?, ?, ?)',
    [nurse_id, ward_id, shift_date, shift_type],
    function(err) {
      if (err) {
        if (err.message.includes('UNIQUE constraint')) {
          return res.status(400).json({ error: 'Nurse already assigned to this shift' });
        }
        return res.status(500).json({ error: 'Failed to create schedule' });
      }
      res.status(201).json({
        message: 'Schedule created successfully',
        schedule: { id: this.lastID, nurse_id, ward_id, shift_date, shift_type }
      });
    }
  );
});

// Delete schedule (Admin only)
router.delete('/:id', requireRole('admin'), (req, res) => {
  db.run('DELETE FROM schedules WHERE id = ?', [req.params.id], function(err) {
    if (err) {
      return res.status(500).json({ error: 'Failed to delete schedule' });
    }
    if (this.changes === 0) {
      return res.status(404).json({ error: 'Schedule not found' });
    }
    res.json({ message: 'Schedule deleted successfully' });
  });
});

module.exports = router;

