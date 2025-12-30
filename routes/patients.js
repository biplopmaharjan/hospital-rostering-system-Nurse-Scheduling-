const express = require('express');
const { body, validationResult } = require('express-validator');
const db = require('../config/database');
const { authenticateToken, requireRole } = require('../middleware/auth');

const router = express.Router();

// All patient routes require authentication
router.use(authenticateToken);

// Get all patients with ward info, ordered by priority (highest first)
router.get('/', (req, res) => {
  const query = `
    SELECT p.*, w.name as ward_name, w.capacity as ward_capacity
    FROM patients p
    JOIN wards w ON p.ward_id = w.id
    ORDER BY p.priority DESC, p.admission_date ASC
  `;
  
  db.all(query, (err, patients) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    res.json({ patients });
  });
});

// Get patients by ward
router.get('/ward/:wardId', (req, res) => {
  const query = `
    SELECT p.*, w.name as ward_name
    FROM patients p
    JOIN wards w ON p.ward_id = w.id
    WHERE p.ward_id = ?
    ORDER BY p.priority DESC, p.admission_date ASC
  `;
  
  db.all(query, [req.params.wardId], (err, patients) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    res.json({ patients });
  });
});

// Get single patient
router.get('/:id', (req, res) => {
  const query = `
    SELECT p.*, w.name as ward_name
    FROM patients p
    JOIN wards w ON p.ward_id = w.id
    WHERE p.id = ?
  `;
  
  db.get(query, [req.params.id], (err, patient) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    if (!patient) {
      return res.status(404).json({ error: 'Patient not found' });
    }
    res.json({ patient });
  });
});

// Create patient (Admin only)
router.post('/', requireRole('admin'), [
  body('name').trim().notEmpty().withMessage('Patient name is required'),
  body('ward_id').isInt().withMessage('Valid ward ID is required'),
  body('priority').isInt({ min: 1, max: 5 }).withMessage('Priority must be between 1 and 5')
], (req, res) => {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).json({ errors: errors.array() });
  }

  const { name, ward_id, priority, condition } = req.body;

  // Verify ward exists
  db.get('SELECT id FROM wards WHERE id = ?', [ward_id], (err, ward) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    if (!ward) {
      return res.status(404).json({ error: 'Ward not found' });
    }

    db.run(
      'INSERT INTO patients (name, ward_id, priority, condition) VALUES (?, ?, ?, ?)',
      [name, ward_id, priority, condition || null],
      function(err) {
        if (err) {
          return res.status(500).json({ error: 'Failed to create patient' });
        }
        res.status(201).json({
          message: 'Patient created successfully',
          patient: { id: this.lastID, name, ward_id, priority, condition }
        });
      }
    );
  });
});

// Update patient (Admin only)
router.put('/:id', requireRole('admin'), [
  body('name').trim().notEmpty().withMessage('Patient name is required'),
  body('priority').isInt({ min: 1, max: 5 }).withMessage('Priority must be between 1 and 5')
], (req, res) => {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).json({ errors: errors.array() });
  }

  const { name, ward_id, priority, condition } = req.body;

  db.run(
    'UPDATE patients SET name = ?, ward_id = ?, priority = ?, condition = ? WHERE id = ?',
    [name, ward_id, priority, condition || null, req.params.id],
    function(err) {
      if (err) {
        return res.status(500).json({ error: 'Failed to update patient' });
      }
      if (this.changes === 0) {
        return res.status(404).json({ error: 'Patient not found' });
      }
      res.json({ message: 'Patient updated successfully' });
    }
  );
});

// Delete patient (Admin only)
router.delete('/:id', requireRole('admin'), (req, res) => {
  db.run('DELETE FROM patients WHERE id = ?', [req.params.id], function(err) {
    if (err) {
      return res.status(500).json({ error: 'Failed to delete patient' });
    }
    if (this.changes === 0) {
      return res.status(404).json({ error: 'Patient not found' });
    }
    res.json({ message: 'Patient deleted successfully' });
  });
});

module.exports = router;

