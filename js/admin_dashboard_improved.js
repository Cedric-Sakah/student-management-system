// Enhanced Admin Dashboard JavaScript

class AdminDashboard {
    constructor() {
        this.currentTab = 'dashboard';
        this.students = [];
        this.courses = [];
        this.programs = [];
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadInitialData();
    }

    setupEventListeners() {
        // Tab navigation
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', (e) => this.switchTab(e.target.dataset.tab));
        });

        // Mobile menu toggle
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', this.toggleMobileMenu);
        }

        // Modal controls
        this.setupModalControls();

        // Form submissions
        this.setupFormSubmissions();

        // Search functionality
        this.setupSearch();

        // Quick action cards
        this.setupQuickActions();
    }

    setupModalControls() {
        // Add Student Modal
        const addStudentBtn = document.getElementById('addStudentBtn');
        const addStudentModal = document.getElementById('addStudentModal');
        const cancelAddStudent = document.getElementById('cancelAddStudent');

        if (addStudentBtn && addStudentModal) {
            addStudentBtn.addEventListener('click', () => this.openModal('addStudentModal'));
            
            if (cancelAddStudent) {
                cancelAddStudent.addEventListener('click', () => this.closeModal('addStudentModal'));
            }

            // Close modal when clicking outside
            addStudentModal.addEventListener('click', (e) => {
                if (e.target === addStudentModal) {
                    this.closeModal('addStudentModal');
                }
            });
        }

        // Generate Matricule
        const generateMatriculeBtn = document.getElementById('generateMatricule');
        const studentProgramSelect = document.getElementById('studentProgram');
        
        if (generateMatriculeBtn && studentProgramSelect) {
            generateMatriculeBtn.addEventListener('click', this.generateMatricule.bind(this));
            studentProgramSelect.addEventListener('change', () => {
                if (studentProgramSelect.value) {
                    this.generateMatricule();
                }
            });
        }
    }

    setupFormSubmissions() {
        // Add Student Form
        const confirmAddStudent = document.getElementById('confirmAddStudent');
        if (confirmAddStudent) {
            confirmAddStudent.addEventListener('click', this.addStudent.bind(this));
        }

        // Save Marks Form
        const saveMarksBtn = document.getElementById('saveMarksBtn');
        if (saveMarksBtn) {
            saveMarksBtn.addEventListener('click', this.saveMarks.bind(this));
        }
    }

    setupSearch() {
        const searchBar = document.querySelector('.search-bar');
        if (searchBar) {
            let searchTimeout;
            searchBar.addEventListener('input', (e) => {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    this.searchStudents(e.target.value);
                }, 300);
            });
        }
    }

    setupQuickActions() {
        document.querySelectorAll('.card[data-action]').forEach(card => {
            card.addEventListener('click', (e) => {
                const action = card.dataset.action;
                this.handleQuickAction(action);
            });
        });
    }

    // Tab Management
    switchTab(tabId) {
        if (!tabId) return;

        // Update tab buttons
        document.querySelectorAll('.tab').forEach(tab => {
            tab.classList.remove('active');
        });
        document.querySelector(`[data-tab="${tabId}"]`).classList.add('active');

        // Update tab content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
        });
        document.getElementById(tabId).classList.add('active');

        this.currentTab = tabId;

        // Load tab-specific data
        this.loadTabData(tabId);
    }

    // Modal Management
    openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('show');
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    }

    closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
            this.resetModalForm(modalId);
        }
    }

    resetModalForm(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            const form = modal.querySelector('form') || modal;
            const inputs = form.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                if (input.type === 'checkbox' || input.type === 'radio') {
                    input.checked = false;
                } else {
                    input.value = '';
                }
            });

            // Reset matricule preview
            const matriculePreview = document.getElementById('matriculePreview');
            if (matriculePreview) {
                matriculePreview.textContent = '[Select program to generate]';
            }
        }
    }

    // Mobile Menu
    toggleMobileMenu() {
        const nav = document.querySelector('nav');
        if (nav) {
            nav.classList.toggle('show');
        }
    }

    // Data Loading
    async loadInitialData() {
        try {
            await Promise.all([
                this.loadPrograms(),
                this.loadCourses()
            ]);
        } catch (error) {
            console.error('Error loading initial data:', error);
            this.showNotification('Error loading initial data', 'error');
        }
    }

    async loadTabData(tabId) {
        switch (tabId) {
            case 'students':
                await this.loadStudents();
                break;
            case 'marks':
                await this.loadResults();
                break;
        }
    }

    async loadPrograms() {
        try {
            // This would typically be an API call
            // For now, we'll use the data already in the HTML
            const programSelect = document.getElementById('studentProgram');
            if (programSelect) {
                this.programs = Array.from(programSelect.options).map(option => ({
                    id: option.dataset.id,
                    code: option.value,
                    name: option.textContent
                })).filter(p => p.id);
            }
        } catch (error) {
            console.error('Error loading programs:', error);
        }
    }

    async loadCourses() {
        try {
            // This would typically be an API call
            // For now, we'll use the data already in the HTML
            const courseSelect = document.getElementById('courseSelect');
            if (courseSelect) {
                this.courses = Array.from(courseSelect.options).map(option => ({
                    id: option.value,
                    name: option.textContent
                })).filter(c => c.id);
            }
        } catch (error) {
            console.error('Error loading courses:', error);
        }
    }

    async loadStudents(search = '') {
        try {
            const params = new URLSearchParams();
            if (search) params.append('search', search);

            const response = await fetch(`api_students.php?${params}`);
            const result = await response.json();

            if (result.success) {
                this.students = result.data.students;
                this.renderStudentsTable();
            } else {
                this.showNotification(result.message || 'Error loading students', 'error');
            }
        } catch (error) {
            console.error('Error loading students:', error);
            this.showNotification('Error loading students', 'error');
        }
    }

    async loadResults() {
        try {
            const response = await fetch('api_marks.php');
            const result = await response.json();

            if (result.success) {
                this.renderResultsTable(result.data.results);
            } else {
                this.showNotification(result.message || 'Error loading results', 'error');
            }
        } catch (error) {
            console.error('Error loading results:', error);
            this.showNotification('Error loading results', 'error');
        }
    }

    // Student Management
    generateMatricule() {
        const programSelect = document.getElementById('studentProgram');
        const matriculePreview = document.getElementById('matriculePreview');

        if (!programSelect || !matriculePreview || !programSelect.value) {
            return;
        }

        const programCode = programSelect.value;
        const year = new Date().getFullYear();
        const randomNum = Math.floor(Math.random() * 900) + 100; // 3-digit random number

        const matricule = `${programCode}-${year}-${randomNum.toString().padStart(3, '0')}`;
        matriculePreview.textContent = matricule;
    }

    async addStudent() {
        const studentName = document.getElementById('studentName').value.trim();
        const studentEmail = document.getElementById('studentEmail').value.trim();
        const programSelect = document.getElementById('studentProgram');
        const matriculePreview = document.getElementById('matriculePreview');

        // Validation
        if (!studentName) {
            this.showNotification('Please enter student name', 'error');
            return;
        }

        if (!studentEmail) {
            this.showNotification('Please enter student email', 'error');
            return;
        }

        if (!programSelect.value) {
            this.showNotification('Please select a program', 'error');
            return;
        }

        if (!matriculePreview.textContent || matriculePreview.textContent.includes('[')) {
            this.showNotification('Please generate a matricule number', 'error');
            return;
        }

        const programId = programSelect.options[programSelect.selectedIndex].dataset.id;

        try {
            this.setButtonLoading('confirmAddStudent', true);

            const response = await fetch('api_students.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    full_name: studentName,
                    email: studentEmail,
                    program_id: parseInt(programId)
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('Student added successfully!', 'success');
                this.closeModal('addStudentModal');
                if (this.currentTab === 'students') {
                    await this.loadStudents();
                }
            } else {
                this.showNotification(result.message || 'Error adding student', 'error');
            }
        } catch (error) {
            console.error('Error adding student:', error);
            this.showNotification('Network error. Please try again.', 'error');
        } finally {
            this.setButtonLoading('confirmAddStudent', false);
        }
    }

    async deleteStudent(studentId, studentName) {
        if (!confirm(`Are you sure you want to delete ${studentName}? This action cannot be undone.`)) {
            return;
        }

        try {
            const response = await fetch(`api_students.php?id=${studentId}`, {
                method: 'DELETE'
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('Student deleted successfully!', 'success');
                await this.loadStudents();
            } else {
                this.showNotification(result.message || 'Error deleting student', 'error');
            }
        } catch (error) {
            console.error('Error deleting student:', error);
            this.showNotification('Network error. Please try again.', 'error');
        }
    }

    // Marks Management
    async saveMarks() {
        const studentId = document.getElementById('studentSelect').value;
        const courseId = document.getElementById('courseSelect').value;
        const midterm = document.getElementById('midterm').value;
        const final = document.getElementById('final').value;

        // Validation
        if (!studentId) {
            this.showNotification('Please select a student', 'error');
            return;
        }

        if (!courseId) {
            this.showNotification('Please select a course', 'error');
            return;
        }

        if (midterm === '' || final === '') {
            this.showNotification('Please enter both midterm and final scores', 'error');
            return;
        }

        if (midterm < 0 || midterm > 100 || final < 0 || final > 100) {
            this.showNotification('Scores must be between 0 and 100', 'error');
            return;
        }

        try {
            this.setButtonLoading('saveMarksBtn', true);

            const response = await fetch('api_marks.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    student_id: parseInt(studentId),
                    course_id: parseInt(courseId),
                    midterm_score: parseFloat(midterm),
                    final_score: parseFloat(final)
                })
            });

            const result = await response.json();

            if (result.success) {
                this.showNotification('Marks saved successfully!', 'success');
                this.clearMarksForm();
                await this.loadResults();
            } else {
                this.showNotification(result.message || 'Error saving marks', 'error');
            }
        } catch (error) {
            console.error('Error saving marks:', error);
            this.showNotification('Network error. Please try again.', 'error');
        } finally {
            this.setButtonLoading('saveMarksBtn', false);
        }
    }

    clearMarksForm() {
        document.getElementById('studentSelect').value = '';
        document.getElementById('courseSelect').value = '';
        document.getElementById('midterm').value = '';
        document.getElementById('final').value = '';
    }

    async generateTranscript(studentId) {
        try {
            // Open transcript in new window
            const transcriptUrl = `generate_transcript.php?student_id=${studentId}&format=html`;
            window.open(transcriptUrl, '_blank', 'width=900,height=700,scrollbars=yes,resizable=yes');
            
            // Log activity
            this.showNotification('Transcript generated successfully!', 'success');
        } catch (error) {
            console.error('Error generating transcript:', error);
            this.showNotification('Error generating transcript', 'error');
        }
    }

    // Search
    searchStudents(searchTerm) {
        if (this.currentTab === 'students') {
            this.loadStudents(searchTerm);
        }
    }

    // Quick Actions
    handleQuickAction(action) {
        switch (action) {
            case 'add-student':
                this.switchTab('students');
                setTimeout(() => this.openModal('addStudentModal'), 100);
                break;
            case 'enter-marks':
                this.switchTab('marks');
                break;
            case 'generate-reports':
                this.showNotification('Reports feature coming soon!', 'info');
                break;
        }
    }

    // Rendering
    renderStudentsTable() {
        const tbody = document.querySelector('#students table tbody');
        if (!tbody) return;

        if (this.students.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center">No students found</td></tr>';
            return;
        }

        tbody.innerHTML = this.students.map(student => `
            <tr>
                <td>${this.escapeHtml(student.matricule)}</td>
                <td>${this.escapeHtml(student.full_name)}</td>
                <td>${this.escapeHtml(student.program_name || 'N/A')}</td>
                <td>
                    <button class="action-btn" onclick="dashboard.editStudent(${student.id})" title="Edit">
                        <i class="material-icons">edit</i>
                    </button>
                    <button class="action-btn" onclick="dashboard.generateTranscript(${student.id})" title="Transcript">
                        <i class="material-icons">description</i>
                    </button>
                    <button class="action-btn delete-btn" onclick="dashboard.deleteStudent(${student.id}, '${this.escapeHtml(student.full_name)}')" title="Delete">
                        <i class="material-icons">delete</i>
                    </button>
                </td>
            </tr>
        `).join('');
    }

    renderResultsTable(results) {
        const tbody = document.querySelector('#marks table tbody');
        if (!tbody) return;

        if (results.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">No results found</td></tr>';
            return;
        }

        tbody.innerHTML = results.map(result => `
            <tr>
                <td>${this.escapeHtml(result.student_name)}</td>
                <td>${this.escapeHtml(result.course_name)}</td>
                <td>${result.midterm_score}</td>
                <td>${result.final_score}</td>
                <td>${new Date(result.created_at).toLocaleDateString()}</td>
                <td>
                    <button class="action-btn" onclick="dashboard.editResult(${result.id})" title="Edit">
                        <i class="material-icons">edit</i>
                    </button>
                </td>
            </tr>
        `).join('');
    }

    // Utility Functions
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    setButtonLoading(buttonId, loading) {
        const button = document.getElementById(buttonId);
        if (!button) return;

        if (loading) {
            button.disabled = true;
            button.innerHTML = '<span class="loading"></span> Processing...';
        } else {
            button.disabled = false;
            // Restore original content based on button ID
            switch (buttonId) {
                case 'confirmAddStudent':
                    button.innerHTML = 'Add Student';
                    break;
                case 'saveMarksBtn':
                    button.innerHTML = '<i class="material-icons">save</i> Save Marks';
                    break;
                default:
                    button.innerHTML = 'Submit';
            }
        }
    }

    showNotification(message, type = 'info') {
        // Remove existing notifications
        document.querySelectorAll('.notification').forEach(n => n.remove());

        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        notification.textContent = message;

        document.body.appendChild(notification);

        // Auto remove after 5 seconds
        setTimeout(() => {
            notification.remove();
        }, 5000);

        // Allow manual removal
        notification.addEventListener('click', () => {
            notification.remove();
        });
    }

    showTranscriptModal(transcriptData) {
        // Create and show transcript modal
        const modal = document.createElement('div');
        modal.className = 'modal show';
        modal.style.display = 'flex';
        
        modal.innerHTML = `
            <div class="modal-content" style="max-width: 800px;">
                <h2 class="modal-title">Student Transcript</h2>
                <div class="transcript-content">
                    <div class="student-info">
                        <h3>${this.escapeHtml(transcriptData.student.full_name)}</h3>
                        <p><strong>Matricule:</strong> ${this.escapeHtml(transcriptData.student.matricule)}</p>
                        <p><strong>Program:</strong> ${this.escapeHtml(transcriptData.student.program_name)}</p>
                        <p><strong>Email:</strong> ${this.escapeHtml(transcriptData.student.email)}</p>
                    </div>
                    
                    ${transcriptData.semesters.map(semester => `
                        <div class="semester-section">
                            <h4>${this.escapeHtml(semester.name)}</h4>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Course Code</th>
                                        <th>Course Name</th>
                                        <th>Credits</th>
                                        <th>Grade</th>
                                        <th>GPA Points</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${semester.courses.map(course => `
                                        <tr>
                                            <td>${this.escapeHtml(course.course_code)}</td>
                                            <td>${this.escapeHtml(course.course_name)}</td>
                                            <td>${course.credits}</td>
                                            <td>${course.grade}</td>
                                            <td>${course.gpa_points}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                            <p><strong>Semester GPA:</strong> ${semester.semester_gpa}</p>
                        </div>
                    `).join('')}
                    
                    <div class="transcript-summary">
                        <h4>Summary</h4>
                        <p><strong>Total Credits:</strong> ${transcriptData.summary.total_credits}</p>
                        <p><strong>Overall GPA:</strong> ${transcriptData.summary.overall_gpa}</p>
                        <p><strong>Total Courses:</strong> ${transcriptData.summary.total_courses}</p>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button class="btn" onclick="this.closest('.modal').remove()">Close</button>
                    <button class="btn btn-primary" onclick="window.print()">Print</button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        // Close modal when clicking outside
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.remove();
            }
        });
    }

    // Placeholder methods for future implementation
    editStudent(studentId) {
        this.showNotification('Edit student feature coming soon!', 'info');
    }

    editResult(resultId) {
        this.showNotification('Edit result feature coming soon!', 'info');
    }
}

// Initialize dashboard when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    window.dashboard = new AdminDashboard();
});

// Handle keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Escape key to close modals
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal.show').forEach(modal => {
            modal.classList.remove('show');
            modal.style.display = 'none';
        });
        document.body.style.overflow = 'auto';
    }
});

