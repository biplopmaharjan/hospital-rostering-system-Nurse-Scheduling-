const express = require('express');
const { body, validationResult } = require('express-validator');
const bcrypt = require('bcryptjs');
const db = require('../config/database');
const { authenticateToken, requireRole } = require('../middleware/auth');

const router = express.Router();

// All user routes require authentication
router.use(authenticateToken);

// Get all nurses (Admin only)
router.get('/nurses', requireRole('admin'), (req, res) => {
  db.all('SELECT id, username, email, full_name, role FROM users WHERE role = ?', ['nurse'], (err, nurses) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    res.json({ nurses });
  });
});

// Get all users (Admin only)
router.get('/', requireRole('admin'), (req, res) => {
  db.all('SELECT id, username, email, full_name, role, created_at FROM users ORDER BY role, full_name', (err, users) => {
    if (err) {
      return res.status(500).json({ error: 'Database error' });
    }
    res.json({ users });
  });
});

// Update user (Admin only, or user updating themselves)
router.put('/:id', [
  body('full_name').optional().trim().notEmpty().withMessage('Full name cannot be empty'),
  body('email').optional().isEmail().withMessage('Invalid email')
], (req, res) => {
  const errors = validationResult(req);
  if (!errors.isEmpty()) {
    return res.status(400).json({ errors: errors.array() });
  }

  // Check if user is admin or updating themselves
  if (req.user.role !== 'admin' && req.user.id !== parseInt(req.params.id)) {
    return res.status(403).json({ error: 'Insufficient permissions' });
  }

  const { full_name, email } = req.body;
  const updates = [];
  const values = [];

  if (full_name) {
    updates.push('full_name = ?');
    values.push(full_name);
  }
  if (email) {
    updates.push('email = ?');
    values.push(email);
  }

  if (updates.length === 0) {
    return res.status(400).json({ error: 'No valid fields to update' });
  }

  values.push(req.params.id);

  db.run(
    `UPDATE users SET ${updates.join(', ')} WHERE id = ?`,
    values,
    function(err) {
      if (err) {
        return res.status(500).json({ error: 'Failed to update user' });
      }
      if (this.changes === 0) {
        return res.status(404).json({ error: 'User not found' });
      }
      res.json({ message: 'User updated successfully' });
    }
  );
});

// Delete user (Admin only)
router.delete('/:id', requireRole('admin'), (req, res) => {
  if (req.user.id === parseInt(req.params.id)) {
    return res.status(400).json({ error: 'Cannot delete your own account' });
  }

  db.run('DELETE FROM users WHERE id = ?', [req.params.id], function(err) {
    if (err) {
      return res.status(500).json({ error: 'Failed to delete user' });
    }
    if (this.changes === 0) {
      return res.status(404).json({ error: 'User not found' });
    }
    res.json({ message: 'User deleted successfully' });
  });
});

module.exports = router;

