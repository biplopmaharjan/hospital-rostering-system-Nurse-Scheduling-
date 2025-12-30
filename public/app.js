// API Configuration
const API_BASE = '/api';
let currentUser = null;
let authToken = null;

// Initialize app
document.addEventListener('DOMContentLoaded', () => {
    checkAuth();
    setupEventListeners();
});

// Check authentication
function checkAuth() {
    authToken = localStorage.getItem('authToken');
    if (authToken) {
        fetchUserInfo();
    } else {
        showPage('loginPage');
    }
}

// Fetch current user info
async function fetchUserInfo() {
    try {
        const response = await fetch(`${API_BASE}/auth/me`, {
            headers: { 'Authorization': `Bearer ${authToken}` }
        });
        if (response.ok) {
            const data = await response.json();
            currentUser = data.user;
            showPage('dashboardPage');
            updateUI();
            
            // Redirect based on role
            if (currentUser.role === 'admin') {
                navigateToPage('adminDashboard');
                loadAdminDashboard();
            } else if (currentUser.role === 'nurse') {
                navigateToPage('nurseHome');
                loadNurseHome();
            }
        } else {
            localStorage.removeItem('authToken');
            showPage('loginPage');
        }
    } catch (error) {
        console.error('Error fetching user info:', error);
        showPage('loginPage');
    }
}

// Setup event listeners
function setupEventListeners() {
    // Login form
    document.getElementById('loginForm').addEventListener('submit', handleLogin);
    document.getElementById('logoutBtn').addEventListener('click', handleLogout);

    // Navigation
    document.querySelectorAll('.nav-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const page = e.target.dataset.page;
            navigateToPage(page);
        });
    });

    // Modal
    document.querySelector('.modal-close').addEventListener('click', closeModal);
    document.getElementById('modalOverlay').addEventListener('click', (e) => {
        if (e.target.id === 'modalOverlay') closeModal();
    });

    // Buttons
    document.getElementById('addWardBtn')?.addEventListener('click', () => showWardModal());
    document.getElementById('addPatientBtn')?.addEventListener('click', () => showPatientModal());
    document.getElementById('generateScheduleBtn')?.addEventListener('click', generateSchedule);
    document.getElementById('viewMyScheduleBtn')?.addEventListener('click', viewMySchedule);
    document.getElementById('addUserBtn')?.addEventListener('click', () => showUserModal());
}

// Authentication
async function handleLogin(e) {
    e.preventDefault();
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    const errorDiv = document.getElementById('loginError');
    const loginBtn = e.target.querySelector('button[type="submit"]');
    const loginBtnText = document.getElementById('loginBtnText');
    const loginBtnSpinner = document.getElementById('loginBtnSpinner');

    // Clear previous errors
    errorDiv.textContent = '';
    errorDiv.classList.remove('error-message');
    
    // Show loading state
    loginBtn.disabled = true;
    loginBtnText.classList.add('hidden');
    loginBtnSpinner.classList.remove('hidden');

    try {
        const response = await fetch(`${API_BASE}/auth/login`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password })
        });

        const data = await response.json();

        if (response.ok) {
            authToken = data.token;
            currentUser = data.user;
            localStorage.setItem('authToken', authToken);
            
            // Role-based redirection
            redirectBasedOnRole();
        } else {
            errorDiv.textContent = data.error || 'Invalid email or password';
            errorDiv.classList.add('error-message');
            loginBtn.disabled = false;
            loginBtnText.classList.remove('hidden');
            loginBtnSpinner.classList.add('hidden');
        }
    } catch (error) {
        errorDiv.textContent = 'Network error. Please try again.';
        errorDiv.classList.add('error-message');
        loginBtn.disabled = false;
        loginBtnText.classList.remove('hidden');
        loginBtnSpinner.classList.add('hidden');
    }
}

// Role-based redirection after login
function redirectBasedOnRole() {
    if (!currentUser) return;

    showPage('dashboardPage');
    updateUI();

    if (currentUser.role === 'admin') {
        // Admin → Admin Dashboard
        navigateToPage('adminDashboard');
        loadAdminDashboard();
    } else if (currentUser.role === 'nurse') {
        // Nurse → Home Page
        navigateToPage('nurseHome');
        loadNurseHome();
    }
}

function handleLogout() {
    localStorage.removeItem('authToken');
    authToken = null;
    currentUser = null;
    showPage('loginPage');
}

// API Helper
async function apiCall(endpoint, options = {}) {
    const defaultHeaders = {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${authToken}`
    };

    const response = await fetch(`${API_BASE}${endpoint}`, {
        ...options,
        headers: { ...defaultHeaders, ...options.headers }
    });

    const data = await response.json();
    if (!response.ok) {
        throw new Error(data.error || 'API request failed');
    }
    return data;
}

// UI Helpers
function showPage(pageId) {
    document.querySelectorAll('.page').forEach(page => page.classList.add('hidden'));
    document.getElementById(pageId).classList.remove('hidden');
}

function updateUI() {
    if (!currentUser) return;

    document.getElementById('userName').textContent = currentUser.full_name;
    document.getElementById('userRole').textContent = currentUser.role;

    // Show/hide features based on role
    const isAdmin = currentUser.role === 'admin';
    const isNurse = currentUser.role === 'nurse';

    // Navigation buttons
    document.getElementById('adminDashboardBtn').classList.toggle('hidden', !isAdmin);
    document.getElementById('nurseHomeBtn').classList.toggle('hidden', !isNurse);
    document.getElementById('adminWardsBtn').classList.toggle('hidden', !isAdmin);
    document.getElementById('adminPatientsBtn').classList.toggle('hidden', !isAdmin);
    document.getElementById('adminSchedulesBtn').classList.toggle('hidden', !isAdmin);
    document.getElementById('adminNav').classList.toggle('hidden', !isAdmin);

    // Admin-only buttons
    document.querySelectorAll('[id$="Btn"]').forEach(btn => {
        if (btn.id.includes('add') || btn.id.includes('generate')) {
            btn.classList.toggle('hidden', !isAdmin);
        }
    });
    document.getElementById('patientActionsHeader')?.classList.toggle('hidden', !isAdmin);
    document.getElementById('scheduleActionsHeader')?.classList.toggle('hidden', !isAdmin);

    // Welcome messages
    if (isAdmin) {
        document.getElementById('adminWelcomeName').textContent = currentUser.full_name;
    }
    if (isNurse) {
        document.getElementById('nurseWelcomeName').textContent = currentUser.full_name;
    }
}

function navigateToPage(page) {
    document.querySelectorAll('.view').forEach(view => view.classList.add('hidden'));
    document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
    
    const viewElement = document.getElementById(`${page}View`);
    if (viewElement) {
        viewElement.classList.remove('hidden');
    }
    
    const navBtn = document.querySelector(`[data-page="${page}"]`);
    if (navBtn) {
        navBtn.classList.add('active');
    }

    switch(page) {
        case 'adminDashboard': loadAdminDashboard(); break;
        case 'nurseHome': loadNurseHome(); break;
        case 'wards': loadWards(); break;
        case 'patients': loadPatients(); break;
        case 'schedules': loadSchedules(); break;
        case 'admin': loadUsers(); break;
    }
}

// Admin Dashboard
async function loadAdminDashboard() {
    try {
        const [wards, patients, nurses, schedules] = await Promise.all([
            apiCall('/wards'),
            apiCall('/patients'),
            apiCall('/users/nurses'),
            apiCall('/schedules/range?startDate=' + new Date().toISOString().split('T')[0] + '&endDate=' + new Date(Date.now() + 7*24*60*60*1000).toISOString().split('T')[0])
        ]);

        document.getElementById('totalWards').textContent = wards.wards.length;
        document.getElementById('totalPatients').textContent = patients.patients.length;
        document.getElementById('totalNurses').textContent = nurses.nurses.length;
        document.getElementById('upcomingShifts').textContent = schedules.schedules.length;
    } catch (error) {
        console.error('Error loading admin dashboard:', error);
    }
}

// Nurse Home Page
async function loadNurseHome() {
    try {
        const today = new Date();
        const nextWeek = new Date(today.getTime() + 7 * 24 * 60 * 60 * 1000);
        const thisWeekStart = new Date(today);
        thisWeekStart.setDate(today.getDate() - today.getDay()); // Start of week (Sunday)
        const thisWeekEnd = new Date(thisWeekStart);
        thisWeekEnd.setDate(thisWeekStart.getDate() + 6); // End of week (Saturday)

        // Get all nurse's schedules
        const allSchedules = await apiCall('/schedules/my-schedule');
        
        // Filter upcoming schedules (from today onwards)
        const myUpcoming = allSchedules.schedules.filter(s => {
            const scheduleDate = new Date(s.shift_date);
            return scheduleDate >= today;
        });

        // Filter this week's schedules
        const myThisWeek = allSchedules.schedules.filter(s => {
            const scheduleDate = new Date(s.shift_date);
            return scheduleDate >= thisWeekStart && scheduleDate <= thisWeekEnd;
        });

        document.getElementById('myUpcomingShifts').textContent = myUpcoming.length;
        document.getElementById('myThisWeekShifts').textContent = myThisWeek.length;
        document.getElementById('myTotalShifts').textContent = allSchedules.schedules.length;

        // Display upcoming schedule preview (next 5 upcoming shifts)
        displayNurseSchedulePreview(myUpcoming.slice(0, 5));
    } catch (error) {
        console.error('Error loading nurse home:', error);
    }
}

// Display nurse schedule preview
function displayNurseSchedulePreview(schedules) {
    const container = document.getElementById('nurseSchedulePreview');
    container.innerHTML = '';

    if (schedules.length === 0) {
        container.innerHTML = '<p class="no-schedule">No upcoming shifts scheduled.</p>';
        return;
    }

    schedules.forEach(schedule => {
        const item = document.createElement('div');
        item.className = 'schedule-preview-item';
        const date = new Date(schedule.shift_date);
        item.innerHTML = `
            <div class="schedule-date">
                <strong>${date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' })}</strong>
            </div>
            <div class="schedule-details">
                <span class="shift-badge shift-${schedule.shift_type}">${schedule.shift_type}</span>
                <span class="ward-name">${schedule.ward_name}</span>
            </div>
        `;
        container.appendChild(item);
    });
}

// Wards
async function loadWards() {
    try {
        const data = await apiCall('/wards');
        const container = document.getElementById('wardsList');
        container.innerHTML = '';

        data.wards.forEach(ward => {
            const card = document.createElement('div');
            card.className = 'card';
            card.innerHTML = `
                <h3>${ward.name}</h3>
                <p>Capacity: ${ward.capacity}</p>
                ${ward.description ? `<p>${ward.description}</p>` : ''}
                ${currentUser?.role === 'admin' ? `
                    <div class="card-actions">
                        <button class="btn btn-secondary btn-small" onclick="editWard(${ward.id})">Edit</button>
                        <button class="btn btn-danger btn-small" onclick="deleteWard(${ward.id})">Delete</button>
                    </div>
                ` : ''}
            `;
            container.appendChild(card);
        });
    } catch (error) {
        console.error('Error loading wards:', error);
    }
}

function showWardModal(ward = null) {
    const title = ward ? 'Edit Ward' : 'Add Ward';
    const body = `
        <form id="wardForm">
            <div class="form-group">
                <label>Name</label>
                <input type="text" id="wardName" value="${ward?.name || ''}" required>
            </div>
            <div class="form-group">
                <label>Capacity</label>
                <input type="number" id="wardCapacity" value="${ward?.capacity || ''}" required min="1">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea id="wardDescription">${ward?.description || ''}</textarea>
            </div>
            <button type="submit" class="btn btn-primary">${ward ? 'Update' : 'Create'}</button>
        </form>
    `;
    showModal(title, body);
    
    document.getElementById('wardForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const data = {
                name: document.getElementById('wardName').value,
                capacity: parseInt(document.getElementById('wardCapacity').value),
                description: document.getElementById('wardDescription').value
            };
            
            if (ward) {
                await apiCall(`/wards/${ward.id}`, { method: 'PUT', body: JSON.stringify(data) });
            } else {
                await apiCall('/wards', { method: 'POST', body: JSON.stringify(data) });
            }
            closeModal();
            loadWards();
        } catch (error) {
            alert(error.message);
        }
    });
}

async function editWard(id) {
    try {
        const data = await apiCall(`/wards/${id}`);
        showWardModal(data.ward);
    } catch (error) {
        alert(error.message);
    }
}

async function deleteWard(id) {
    if (!confirm('Are you sure you want to delete this ward?')) return;
    try {
        await apiCall(`/wards/${id}`, { method: 'DELETE' });
        loadWards();
    } catch (error) {
        alert(error.message);
    }
}

// Patients
async function loadPatients() {
    try {
        const data = await apiCall('/patients');
        const tbody = document.getElementById('patientsTableBody');
        tbody.innerHTML = '';

        data.patients.forEach(patient => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${patient.name}</td>
                <td>${patient.ward_name}</td>
                <td><span class="priority-badge priority-${patient.priority}">Priority ${patient.priority}</span></td>
                <td>${patient.condition || '-'}</td>
                <td>${new Date(patient.admission_date).toLocaleDateString()}</td>
                ${currentUser?.role === 'admin' ? `
                    <td>
                        <button class="btn btn-secondary btn-small" onclick="editPatient(${patient.id})">Edit</button>
                        <button class="btn btn-danger btn-small" onclick="deletePatient(${patient.id})">Delete</button>
                    </td>
                ` : ''}
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Error loading patients:', error);
    }
}

function showPatientModal(patient = null) {
    const title = patient ? 'Edit Patient' : 'Add Patient';
    showModal(title, '<div id="patientFormContainer"></div>');
    
    // Load wards for dropdown
    apiCall('/wards').then(data => {
        const container = document.getElementById('patientFormContainer');
        container.innerHTML = `
            <form id="patientForm">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" id="patientName" value="${patient?.name || ''}" required>
                </div>
                <div class="form-group">
                    <label>Ward</label>
                    <select id="patientWard" required>
                        ${data.wards.map(w => `<option value="${w.id}" ${patient?.ward_id === w.id ? 'selected' : ''}>${w.name}</option>`).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label>Priority (1-5)</label>
                    <input type="number" id="patientPriority" value="${patient?.priority || 3}" min="1" max="5" required>
                </div>
                <div class="form-group">
                    <label>Condition</label>
                    <textarea id="patientCondition">${patient?.condition || ''}</textarea>
                </div>
                <button type="submit" class="btn btn-primary">${patient ? 'Update' : 'Create'}</button>
            </form>
        `;
        
        document.getElementById('patientForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            try {
                const formData = {
                    name: document.getElementById('patientName').value,
                    ward_id: parseInt(document.getElementById('patientWard').value),
                    priority: parseInt(document.getElementById('patientPriority').value),
                    condition: document.getElementById('patientCondition').value
                };
                
                if (patient) {
                    await apiCall(`/patients/${patient.id}`, { method: 'PUT', body: JSON.stringify(formData) });
                } else {
                    await apiCall('/patients', { method: 'POST', body: JSON.stringify(formData) });
                }
                closeModal();
                loadPatients();
            } catch (error) {
                alert(error.message);
            }
        });
    });
}

async function editPatient(id) {
    try {
        const data = await apiCall(`/patients/${id}`);
        showPatientModal(data.patient);
    } catch (error) {
        alert(error.message);
    }
}

async function deletePatient(id) {
    if (!confirm('Are you sure you want to delete this patient?')) return;
    try {
        await apiCall(`/patients/${id}`, { method: 'DELETE' });
        loadPatients();
    } catch (error) {
        alert(error.message);
    }
}

// Schedules
async function loadSchedules() {
    const startDate = document.getElementById('scheduleStartDate').value || new Date().toISOString().split('T')[0];
    const endDate = document.getElementById('scheduleEndDate').value || new Date(Date.now() + 7*24*60*60*1000).toISOString().split('T')[0];
    
    try {
        const data = await apiCall(`/schedules/range?startDate=${startDate}&endDate=${endDate}`);
        const tbody = document.getElementById('schedulesTableBody');
        tbody.innerHTML = '';

        data.schedules.forEach(schedule => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${new Date(schedule.shift_date).toLocaleDateString()}</td>
                <td><span class="shift-badge shift-${schedule.shift_type}">${schedule.shift_type}</span></td>
                <td>${schedule.nurse_name}</td>
                <td>${schedule.ward_name}</td>
                ${currentUser?.role === 'admin' ? `
                    <td>
                        <button class="btn btn-danger btn-small" onclick="deleteSchedule(${schedule.id})">Delete</button>
                    </td>
                ` : ''}
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Error loading schedules:', error);
    }
}

async function generateSchedule() {
    const startDate = document.getElementById('scheduleStartDate').value;
    const endDate = document.getElementById('scheduleEndDate').value;
    const nursesPerShift = parseInt(document.getElementById('nursesPerShift').value) || 2;

    if (!startDate || !endDate) {
        alert('Please select start and end dates');
        return;
    }

    if (!confirm(`Generate schedule from ${startDate} to ${endDate}? This will replace existing schedules.`)) {
        return;
    }

    try {
        await apiCall('/schedules/generate', {
            method: 'POST',
            body: JSON.stringify({ startDate, endDate, nursesPerShift })
        });
        alert('Schedule generated successfully!');
        loadSchedules();
    } catch (error) {
        alert(error.message);
    }
}

async function viewMySchedule() {
    try {
        const data = await apiCall('/schedules/my-schedule');
        const tbody = document.getElementById('schedulesTableBody');
        tbody.innerHTML = '';

        data.schedules.forEach(schedule => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${new Date(schedule.shift_date).toLocaleDateString()}</td>
                <td><span class="shift-badge shift-${schedule.shift_type}">${schedule.shift_type}</span></td>
                <td>${currentUser.full_name}</td>
                <td>${schedule.ward_name}</td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        alert(error.message);
    }
}

async function deleteSchedule(id) {
    if (!confirm('Are you sure you want to delete this schedule?')) return;
    try {
        await apiCall(`/schedules/${id}`, { method: 'DELETE' });
        loadSchedules();
    } catch (error) {
        alert(error.message);
    }
}

// Users (Admin)
async function loadUsers() {
    try {
        const data = await apiCall('/users');
        const tbody = document.getElementById('usersTableBody');
        tbody.innerHTML = '';

        data.users.forEach(user => {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>${user.username}</td>
                <td>${user.full_name}</td>
                <td>${user.email}</td>
                <td><span class="role-badge">${user.role}</span></td>
                <td>
                    <button class="btn btn-danger btn-small" onclick="deleteUser(${user.id})" ${user.id === currentUser.id ? 'disabled' : ''}>Delete</button>
                </td>
            `;
            tbody.appendChild(row);
        });
    } catch (error) {
        console.error('Error loading users:', error);
    }
}

function showUserModal() {
    showModal('Add User', '<div id="userFormContainer"></div>');
    const container = document.getElementById('userFormContainer');
    container.innerHTML = `
        <form id="userForm">
            <div class="form-group">
                <label>Username</label>
                <input type="text" id="userUsername" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" id="userEmail" required>
            </div>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" id="userFullName" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" id="userPassword" required minlength="6">
            </div>
            <div class="form-group">
                <label>Role</label>
                <select id="userRole" required>
                    <option value="nurse">Nurse</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Create</button>
        </form>
    `;
    
    document.getElementById('userForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
            const formData = {
                username: document.getElementById('userUsername').value,
                email: document.getElementById('userEmail').value,
                full_name: document.getElementById('userFullName').value,
                password: document.getElementById('userPassword').value,
                role: document.getElementById('userRole').value
            };
            
            await apiCall('/auth/register', { method: 'POST', body: JSON.stringify(formData) });
            closeModal();
            loadUsers();
        } catch (error) {
            alert(error.message);
        }
    });
}

async function deleteUser(id) {
    if (!confirm('Are you sure you want to delete this user?')) return;
    try {
        await apiCall(`/users/${id}`, { method: 'DELETE' });
        loadUsers();
    } catch (error) {
        alert(error.message);
    }
}

// Modal
function showModal(title, body) {
    document.getElementById('modalTitle').textContent = title;
    document.getElementById('modalBody').innerHTML = body;
    document.getElementById('modalOverlay').classList.remove('hidden');
}

function closeModal() {
    document.getElementById('modalOverlay').classList.add('hidden');
}

// Make functions global for onclick handlers
window.editWard = editWard;
window.deleteWard = deleteWard;
window.editPatient = editPatient;
window.deletePatient = deletePatient;
window.deleteSchedule = deleteSchedule;
window.deleteUser = deleteUser;
window.navigateToPage = navigateToPage;

