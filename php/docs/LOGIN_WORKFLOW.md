# Login Page Workflow - Nurse Rostering System

## Overview

The login workflow provides secure authentication with role-based redirection. Users enter their email and password, credentials are validated, and they are automatically redirected to the appropriate dashboard based on their role.

## Workflow Diagram

```
┌─────────────────┐
│   Login Page    │
│  (Email/Pass)   │
└────────┬────────┘
         │
         │ User submits form
         ▼
┌─────────────────┐
│  Validate Input │
│  (Email format) │
└────────┬────────┘
         │
         │ POST /api/auth/login
         ▼
┌─────────────────┐
│  Backend Auth   │
│  - Check email  │
│  - Verify pass  │
│  - Generate JWT │
└────────┬────────┘
         │
         │ Response with token & user data
         ▼
┌─────────────────┐
│  Store Token    │
│  (localStorage) │
└────────┬────────┘
         │
         │ Check user.role
         ▼
    ┌────┴────┐
    │         │
    ▼         ▼
┌────────┐ ┌────────┐
│ Admin  │ │ Nurse  │
│ Role   │ │ Role   │
└───┬────┘ └───┬────┘
    │         │
    ▼         ▼
┌────────┐ ┌────────┐
│ Admin  │ │ Nurse  │
│Dashboard│ │ Home  │
└────────┘ └────────┘
```

## Step-by-Step Process

### 1. **Login Page Display**
- User navigates to the application
- Login page is displayed with:
  - Email input field
  - Password input field
  - Login button
  - Error message area (initially hidden)

### 2. **User Input**
- User enters:
  - **Email**: Valid email address (e.g., `nurse@hospital.com`)
  - **Password**: User's password
- Form validation:
  - Email format validation (HTML5 + backend)
  - Password required field

### 3. **Form Submission**
- User clicks "Login" button
- Form submission triggers:
  - Loading state (spinner shown, button disabled)
  - Previous error messages cleared
  - POST request to `/api/auth/login`

### 4. **Backend Validation**
**Endpoint**: `POST /api/auth/login`

**Request Body**:
```json
{
  "email": "user@hospital.com",
  "password": "userpassword"
}
```

**Validation Process**:
1. Email format validation
2. Password presence check
3. Database lookup by email
4. Password hash comparison (bcrypt)
5. JWT token generation

**Response (Success)**:
```json
{
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
  "user": {
    "id": 1,
    "username": "nurse1",
    "email": "nurse@hospital.com",
    "full_name": "Jane Doe",
    "role": "nurse"
  }
}
```

**Response (Error)**:
```json
{
  "error": "Invalid email or password"
}
```

### 5. **Token Storage**
- JWT token stored in `localStorage` as `authToken`
- Token used for subsequent API requests
- Token expires after 24 hours (configurable)

### 6. **Role-Based Redirection**

#### **Admin Role** → Admin Dashboard
- Redirects to: `adminDashboardView`
- Displays:
  - Welcome message with admin name
  - Statistics cards (Wards, Patients, Nurses, Shifts)
  - Quick action buttons:
    - Manage Wards
    - Manage Patients
    - Generate Schedule
    - Manage Users
- Navigation sidebar shows:
  - Dashboard
  - Wards
  - Patients
  - Schedules
  - Admin Panel

#### **Nurse Role** → Home Page
- Redirects to: `nurseHomeView`
- Displays:
  - Welcome message with nurse name
  - Personal statistics:
    - Upcoming Shifts
    - This Week's Shifts
    - Total Assigned Shifts
  - Schedule preview (next 5 shifts)
  - Link to full schedule
- Navigation sidebar shows:
  - Home
  - My Schedule

### 7. **Error Handling**

**Invalid Credentials**:
- Error message displayed: "Invalid email or password"
- Form remains visible
- User can retry login

**Network Error**:
- Error message: "Network error. Please try again."
- User can retry login

**Validation Errors**:
- Email format errors shown
- Password required errors shown

## Security Features

1. **Password Hashing**: Passwords stored as bcrypt hashes (10 rounds)
2. **JWT Tokens**: Secure token-based authentication
3. **Input Validation**: Email format and required field validation
4. **Error Messages**: Generic error messages to prevent user enumeration
5. **Token Expiration**: Tokens expire after 24 hours
6. **HTTPS Recommended**: For production deployment

## Code Implementation

### Frontend (app.js)

```javascript
async function handleLogin(e) {
    e.preventDefault();
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    
    // Show loading state
    // Make API call
    // Store token
    // Redirect based on role
    redirectBasedOnRole();
}

function redirectBasedOnRole() {
    if (currentUser.role === 'admin') {
        navigateToPage('adminDashboard');
        loadAdminDashboard();
    } else if (currentUser.role === 'nurse') {
        navigateToPage('nurseHome');
        loadNurseHome();
    }
}
```

### Backend (routes/auth.js)

```javascript
router.post('/login', [
  body('email').isEmail(),
  body('password').notEmpty()
], (req, res) => {
  // Validate email format
  // Lookup user by email
  // Compare password hash
  // Generate JWT token
  // Return token and user data
});
```

## User Experience Features

1. **Loading State**: Spinner shown during authentication
2. **Error Feedback**: Clear error messages for failed attempts
3. **Auto-redirect**: Automatic navigation based on role
4. **Persistent Session**: Token stored for page refreshes
5. **Welcome Messages**: Personalized greetings on dashboards

## Testing Scenarios

### Successful Login - Admin
1. Enter admin email: `admin@hospital.com`
2. Enter password: `admin123`
3. Click Login
4. ✅ Redirected to Admin Dashboard
5. ✅ Admin navigation visible
6. ✅ Statistics loaded

### Successful Login - Nurse
1. Enter nurse email: `nurse@hospital.com`
2. Enter password: `nursepassword`
3. Click Login
4. ✅ Redirected to Nurse Home Page
5. ✅ Nurse navigation visible
6. ✅ Personal schedule loaded

### Invalid Credentials
1. Enter incorrect email or password
2. Click Login
3. ✅ Error message displayed
4. ✅ Form remains visible
5. ✅ Can retry login

### Network Error
1. Disconnect network
2. Attempt login
3. ✅ Network error message shown
4. ✅ Can retry after reconnection

## Default Credentials

**Admin Account**:
- Email: `admin@hospital.com` (or username: `admin`)
- Password: `admin123`

⚠️ **Important**: Change default password in production!

## Future Enhancements

- [ ] "Remember Me" functionality
- [ ] Password reset flow
- [ ] Two-factor authentication
- [ ] Account lockout after failed attempts
- [ ] Session timeout warnings
- [ ] Login history/audit log

