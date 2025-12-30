const express = require('express');
const { body, validationResult } = require('express-validator');
const db = require('../config/database');
const { authenticateToken, requireRole } = require('../middleware/auth');

const router = express.Router();

// All ward routes require authentication
router.use(authenticateToken);

// Get all wards
router.get('/', (req, res) => {
  db.all('SELECT * FROM wards ORDER BY name', (err, wards) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    res.json({ wards });
  });
});

// Get single ward
router.get('/:id', (req, res) => {
  db.get('SELECT * FROM wards WHERE id = ?', [req.params.id], (err, ward) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    if (!ward) {
      return res.status(404).json({ error: 'Ward not found' });
    }
    res.json({ ward });
  });
});

// Create ward (Admin only)
router.post('/', requireRole('admin'), [
  body('name').trim().notEmpty().withMessage('Ward name is required'),
  body('capacity').isInt({ min: 1 }).withMessage('Capacity must be a positive integer')
], (req, res) => {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).json({ errors: errors.array() });
  }

  const { name, capacity, description } = req.body;

  db.run(
    'INSERT INTO wards (name, capacity, description) VALUES (?, ?, ?)',
    [name, capacity, description || null],
    function(err) {
      if (err) {
        return res.status(500).json({ error: 'Failed to create ward' });
      }
      res.status(201).json({
        message: 'Ward created successfully',
        ward: { id: this.lastID, name, capacity, description }
      });
    }
  );
});

// Update ward (Admin only)
router.put('/:id', requireRole('admin'), [
  body('name').trim().notEmpty().withMessage('Ward name is required'),
  body('capacity').isInt({ min: 1 }).withMessage('Capacity must be a positive integer')
], (req, res) => {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).json({ errors: errors.array() });
  }

  const { name, capacity, description } = req.body;

  db.run(
    'UPDATE wards SET name = ?, capacity = ?, description = ? WHERE id = ?',
    [name, capacity, description || null, req.params.id],
    function(err) {
      if (err) {
        return res.status(500).json({ error: 'Failed to update ward' });
      }
      if (this.changes === 0) {
        return res.status(404).json({ error: 'Ward not found' });
      }
      res.json({ message: 'Ward updated successfully' });
    }
  );
});

// Delete ward (Admin only)
router.delete('/:id', requireRole('admin'), (req, res) => {
  db.run('DELETE FROM wards WHERE id = ?', [req.params.id], function(err) {
    if (err) {
      return res.status(500).json({ error: 'Failed to delete ward' });
    }
    if (this.changes === 0) {
      return res.status(404).json({ error: 'Ward not found' });
    }
    res.json({ message: 'Ward deleted successfully' });
  });
});

module.exports = router;

