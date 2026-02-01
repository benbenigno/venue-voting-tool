/**
 * Venue Voting Tool - Main Application
 */

const App = {
    user: null,
    selectedVenueId: null,
    siteAccessGranted: false,

    async init() {
        this.bindEvents();
        await this.checkSiteAccess();
    },

    bindEvents() {
        // Site gate form
        document.getElementById('siteGateForm')?.addEventListener('submit', (e) => this.handleSiteGate(e));

        // Auth form tabs
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', (e) => this.switchTab(e.target.dataset.tab));
        });

        // Form submissions
        document.getElementById('createEventForm')?.addEventListener('submit', (e) => this.handleCreateEvent(e));
        document.getElementById('registerForm')?.addEventListener('submit', (e) => this.handleRegister(e));
        document.getElementById('loginForm')?.addEventListener('submit', (e) => this.handleLogin(e));
        document.getElementById('venueForm')?.addEventListener('submit', (e) => this.handleSubmitVenue(e));

        // Logout
        document.getElementById('logoutBtn')?.addEventListener('click', () => this.handleLogout());

        // Admin controls
        document.querySelectorAll('.status-btn').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleStatusChange(e.target.dataset.status));
        });

        // Modal close
        document.querySelectorAll('.modal-close, .modal-overlay').forEach(el => {
            el.addEventListener('click', (e) => {
                if (e.target === el) this.closeModal();
            });
        });

        // Copy code button
        document.getElementById('copyCodeBtn')?.addEventListener('click', () => this.copyCode());
    },

    // Site Gate
    async checkSiteAccess() {
        try {
            const response = await fetch('api/gate.php?action=status');
            const data = await response.json();

            if (data.access_granted) {
                this.siteAccessGranted = true;
                this.hideSiteGate();
                await this.checkAuth();
            } else {
                this.showSiteGate();
            }
        } catch (error) {
            console.error('Site access check failed:', error);
            this.showSiteGate();
        }
    },

    showSiteGate() {
        document.getElementById('siteGateScreen').classList.remove('hidden');
        document.getElementById('authScreen').classList.add('hidden');
        document.getElementById('dashboardScreen').classList.add('hidden');
    },

    hideSiteGate() {
        document.getElementById('siteGateScreen').classList.add('hidden');
    },

    async handleSiteGate(e) {
        e.preventDefault();
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;
        const errorDiv = document.getElementById('siteGateError');

        try {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Verifying...';
            errorDiv.classList.add('hidden');

            const response = await fetch('api/gate.php?action=verify', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    password: form.sitePassword.value
                })
            });

            const data = await response.json();

            if (data.error) {
                throw new Error(data.error);
            }

            this.siteAccessGranted = true;
            this.hideSiteGate();
            await this.checkAuth();

        } catch (error) {
            errorDiv.classList.remove('hidden');
            form.sitePassword.value = '';
            form.sitePassword.focus();
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    },

    // Authentication
    async checkAuth() {
        try {
            const response = await fetch('api/auth.php?action=status');
            const data = await response.json();

            if (data.authenticated) {
                this.user = data.user;
                this.showDashboard();
            } else {
                this.showAuth();
            }
        } catch (error) {
            console.error('Auth check failed:', error);
            this.showAuth();
        }
    },

    showAuth() {
        document.getElementById('siteGateScreen').classList.add('hidden');
        document.getElementById('authScreen').classList.remove('hidden');
        document.getElementById('dashboardScreen').classList.add('hidden');
    },

    showDashboard() {
        document.getElementById('siteGateScreen').classList.add('hidden');
        document.getElementById('authScreen').classList.add('hidden');
        document.getElementById('dashboardScreen').classList.remove('hidden');
        this.updateDashboard();
    },

    switchTab(tabName) {
        document.querySelectorAll('.tab').forEach(tab => {
            tab.classList.toggle('active', tab.dataset.tab === tabName);
        });
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.toggle('hidden', content.id !== `${tabName}Tab`);
        });
    },

    async handleCreateEvent(e) {
        e.preventDefault();
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;

        try {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating...';

            const response = await fetch('api/auth.php?action=create-event', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    name: form.eventName.value,
                    description: form.eventDescription.value
                })
            });

            const data = await response.json();

            if (data.error) {
                throw new Error(data.error);
            }

            // Show success modal with codes
            this.showEventCreatedModal(data.invitation_code, data.admin_code);
            form.reset();

        } catch (error) {
            this.showAlert(error.message, 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    },

    showEventCreatedModal(invitationCode, adminCode) {
        document.getElementById('invitationCode').textContent = invitationCode;
        document.getElementById('adminCode').textContent = adminCode;
        document.getElementById('eventCreatedModal').classList.add('active');
    },

    closeModal() {
        document.querySelectorAll('.modal-overlay').forEach(modal => {
            modal.classList.remove('active');
        });
    },

    async copyCode() {
        const invitationCode = document.getElementById('invitationCode').textContent;
        const adminCode = document.getElementById('adminCode').textContent;
        const text = `Invitation Code: ${invitationCode}\nAdmin Code: ${adminCode}`;

        try {
            await navigator.clipboard.writeText(text);
            this.showAlert('Codes copied to clipboard!', 'success');
        } catch (error) {
            // Fallback for older browsers
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
            this.showAlert('Codes copied to clipboard!', 'success');
        }
    },

    async handleRegister(e) {
        e.preventDefault();
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;

        try {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Creating Account...';

            const response = await fetch('api/auth.php?action=register', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    invitation_code: form.invitationCode.value,
                    username: form.username.value,
                    password: form.password.value
                })
            });

            const data = await response.json();

            if (data.error) {
                throw new Error(data.error);
            }

            this.user = data.user;
            this.showDashboard();
            this.showAlert('Account created successfully!', 'success');

        } catch (error) {
            this.showAlert(error.message, 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    },

    async handleLogin(e) {
        e.preventDefault();
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;

        try {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Signing In...';

            const response = await fetch('api/auth.php?action=login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    invitation_code: form.loginCode.value,
                    username: form.loginUsername.value,
                    password: form.loginPassword.value
                })
            });

            const data = await response.json();

            if (data.error) {
                throw new Error(data.error);
            }

            this.user = data.user;
            this.showDashboard();

        } catch (error) {
            this.showAlert(error.message, 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    },

    async handleLogout() {
        try {
            await fetch('api/auth.php?action=logout');
            this.user = null;
            this.showAuth();
        } catch (error) {
            console.error('Logout failed:', error);
        }
    },

    // Dashboard
    async updateDashboard() {
        // Update header
        document.getElementById('currentUser').textContent = this.user.username;
        document.getElementById('currentEvent').textContent = this.user.event_name;
        document.getElementById('inviteCodeDisplay').textContent = this.user.invitation_code;

        // Show/hide admin controls
        const adminControls = document.getElementById('adminControls');
        if (this.user.is_admin) {
            adminControls.classList.remove('hidden');
            this.updateAdminControls();
        } else {
            adminControls.classList.add('hidden');
        }

        // Update progress steps
        this.updateProgressSteps();

        // Load appropriate content based on status
        await this.loadStats();
        await this.loadContent();
    },

    updateProgressSteps() {
        const steps = ['collecting', 'voting', 'results'];
        const currentIndex = steps.indexOf(this.user.event_status);

        document.querySelectorAll('.progress-step').forEach((step, index) => {
            step.classList.remove('active', 'completed');
            if (index < currentIndex) {
                step.classList.add('completed');
            } else if (index === currentIndex) {
                step.classList.add('active');
            }
        });
    },

    updateAdminControls() {
        document.querySelectorAll('.status-btn').forEach(btn => {
            btn.classList.toggle('btn-primary', btn.dataset.status === this.user.event_status);
            btn.classList.toggle('btn-outline', btn.dataset.status !== this.user.event_status);
        });
    },

    async handleStatusChange(status) {
        try {
            const response = await fetch('api/auth.php?action=update-status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ status })
            });

            const data = await response.json();

            if (data.error) {
                throw new Error(data.error);
            }

            this.user.event_status = status;
            this.updateDashboard();
            this.showAlert(`Event status updated to: ${status}`, 'success');

        } catch (error) {
            this.showAlert(error.message, 'error');
        }
    },

    async loadStats() {
        try {
            const response = await fetch('api/venues.php?action=stats');
            const data = await response.json();

            if (data.stats) {
                document.getElementById('totalUsers').textContent = data.stats.total_users || 0;
                document.getElementById('venuesSubmitted').textContent = data.stats.venues_submitted || 0;
                document.getElementById('votesCast').textContent = data.stats.votes_cast || 0;
            }
        } catch (error) {
            console.error('Failed to load stats:', error);
        }
    },

    async loadContent() {
        const venueSubmission = document.getElementById('venueSubmission');
        const venuesList = document.getElementById('venuesList');
        const votingSection = document.getElementById('votingSection');
        const resultsSection = document.getElementById('resultsSection');

        // Hide all sections first
        venueSubmission.classList.add('hidden');
        venuesList.classList.add('hidden');
        votingSection.classList.add('hidden');
        resultsSection.classList.add('hidden');

        switch (this.user.event_status) {
            case 'collecting':
                if (!this.user.has_submitted_venue) {
                    venueSubmission.classList.remove('hidden');
                } else {
                    venuesList.classList.remove('hidden');
                    await this.loadVenues();
                }
                break;

            case 'voting':
                votingSection.classList.remove('hidden');
                await this.loadVenuesForVoting();
                break;

            case 'results':
                resultsSection.classList.remove('hidden');
                await this.loadResults();
                break;
        }
    },

    // Venue submission
    async handleSubmitVenue(e) {
        e.preventDefault();
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.textContent;

        try {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting...';

            const response = await fetch('api/venues.php?action=submit', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    name: form.venueName.value,
                    google_maps_link: form.googleMapsLink.value,
                    address: form.venueAddress.value,
                    venue_type: form.venueType.value
                })
            });

            const data = await response.json();

            if (data.error) {
                throw new Error(data.error);
            }

            this.user.has_submitted_venue = true;
            form.reset();
            this.showAlert('Venue submitted successfully!', 'success');
            this.loadContent();

        } catch (error) {
            this.showAlert(error.message, 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    },

    async loadVenues() {
        const container = document.getElementById('venuesContainer');
        container.innerHTML = '<div class="loading"><div class="spinner"></div></div>';

        try {
            const response = await fetch('api/venues.php?action=list');
            const data = await response.json();

            if (data.venues && data.venues.length > 0) {
                container.innerHTML = '<div class="venues-grid">' +
                    data.venues.map(venue => this.renderVenueCard(venue, false)).join('') +
                    '</div>';
            } else {
                container.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">📍</div>
                        <h3>No venues yet</h3>
                        <p>Waiting for participants to submit their venue suggestions.</p>
                    </div>
                `;
            }
        } catch (error) {
            container.innerHTML = '<div class="alert alert-error">Failed to load venues</div>';
        }
    },

    async loadVenuesForVoting() {
        const container = document.getElementById('votingContainer');
        container.innerHTML = '<div class="loading"><div class="spinner"></div></div>';

        try {
            const response = await fetch('api/venues.php?action=list');
            const data = await response.json();

            if (this.user.has_voted) {
                container.innerHTML = `
                    <div class="alert alert-success">
                        <strong>Thank you!</strong> Your vote has been recorded. Results will be available once voting closes.
                    </div>
                `;
                return;
            }

            if (data.venues && data.venues.length > 0) {
                const votableVenues = data.venues.filter(v => !v.is_own);

                if (votableVenues.length === 0) {
                    container.innerHTML = `
                        <div class="empty-state">
                            <h3>No venues to vote on</h3>
                            <p>You can only vote for venues submitted by other participants.</p>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = `
                    <div class="alert alert-info">
                        Select a venue to vote for. You cannot vote for your own submission.
                    </div>
                    <div class="venues-grid">
                        ${data.venues.map(venue => this.renderVenueCard(venue, true)).join('')}
                    </div>
                    <div style="margin-top: 20px; text-align: center;">
                        <button id="submitVoteBtn" class="btn btn-success btn-lg" disabled>
                            Submit Vote
                        </button>
                    </div>
                `;

                // Bind vote selection events
                container.querySelectorAll('.vote-select-btn').forEach(btn => {
                    btn.addEventListener('click', (e) => this.selectVenue(parseInt(e.target.dataset.venueId)));
                });

                document.getElementById('submitVoteBtn').addEventListener('click', () => this.submitVote());
            } else {
                container.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">🗳️</div>
                        <h3>No venues to vote on</h3>
                        <p>Venues need to be submitted before voting can begin.</p>
                    </div>
                `;
            }
        } catch (error) {
            container.innerHTML = '<div class="alert alert-error">Failed to load venues</div>';
        }
    },

    selectVenue(venueId) {
        this.selectedVenueId = venueId;

        document.querySelectorAll('.venue-card').forEach(card => {
            card.classList.remove('selected');
        });

        const selectedCard = document.querySelector(`.venue-card[data-venue-id="${venueId}"]`);
        if (selectedCard) {
            selectedCard.classList.add('selected');
        }

        const submitBtn = document.getElementById('submitVoteBtn');
        if (submitBtn) {
            submitBtn.disabled = false;
        }
    },

    async submitVote() {
        if (!this.selectedVenueId) {
            this.showAlert('Please select a venue', 'error');
            return;
        }

        const submitBtn = document.getElementById('submitVoteBtn');
        const originalText = submitBtn.textContent;

        try {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Submitting Vote...';

            const response = await fetch('api/votes.php?action=cast', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ venue_id: this.selectedVenueId })
            });

            const data = await response.json();

            if (data.error) {
                throw new Error(data.error);
            }

            this.user.has_voted = true;
            this.showAlert('Your vote has been recorded!', 'success');
            this.loadContent();

        } catch (error) {
            this.showAlert(error.message, 'error');
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        }
    },

    async loadResults() {
        const container = document.getElementById('resultsContainer');
        container.innerHTML = '<div class="loading"><div class="spinner"></div></div>';

        try {
            const response = await fetch('api/votes.php?action=results');
            const data = await response.json();

            if (data.results && data.results.length > 0) {
                container.innerHTML = `
                    <div class="results-list">
                        ${data.results.map((venue, index) => this.renderResultItem(venue, index + 1)).join('')}
                    </div>
                `;
            } else {
                container.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-state-icon">📊</div>
                        <h3>No results yet</h3>
                        <p>Results will appear here once voting is complete.</p>
                    </div>
                `;
            }
        } catch (error) {
            container.innerHTML = '<div class="alert alert-error">Failed to load results</div>';
        }
    },

    renderVenueCard(venue, showVoteButton) {
        const isOwn = venue.is_own;
        const priceDisplay = venue.price_level ? '$'.repeat(venue.price_level) : '';

        return `
            <div class="venue-card ${isOwn ? 'own-venue' : ''}" data-venue-id="${venue.id}">
                ${venue.photo_url ?
                    `<img src="${venue.photo_url}" alt="${venue.name}" class="venue-image">` :
                    `<div class="venue-image-placeholder">📍</div>`
                }
                <div class="venue-content">
                    <h3 class="venue-name">${this.escapeHtml(venue.name)}</h3>
                    ${venue.address ? `<p class="venue-address">${this.escapeHtml(venue.address)}</p>` : ''}
                    <div class="venue-meta">
                        ${venue.rating ? `<span class="venue-rating">⭐ ${venue.rating}</span>` : ''}
                        ${priceDisplay ? `<span class="venue-price">${priceDisplay}</span>` : ''}
                        ${venue.venue_type ? `<span class="venue-type">${this.escapeHtml(venue.venue_type)}</span>` : ''}
                    </div>
                    ${isOwn ? '<span class="own-badge">Your Submission</span>' : ''}
                    <div class="venue-actions">
                        <a href="${venue.google_maps_link}" target="_blank" rel="noopener" class="btn btn-sm btn-outline">
                            View on Maps
                        </a>
                        ${showVoteButton && !isOwn ?
                            `<button class="btn btn-sm btn-primary vote-select-btn" data-venue-id="${venue.id}">
                                Select
                            </button>` : ''
                        }
                    </div>
                </div>
            </div>
        `;
    },

    renderResultItem(venue, rank) {
        const priceDisplay = venue.price_level ? '$'.repeat(venue.price_level) : '';

        return `
            <div class="result-item">
                <div class="result-rank">${rank}</div>
                <div class="result-info">
                    <div class="result-name">${this.escapeHtml(venue.name)}</div>
                    ${venue.address ? `<div class="result-address">${this.escapeHtml(venue.address)}</div>` : ''}
                    <div style="margin-top: 5px;">
                        ${venue.rating ? `<span style="margin-right: 10px;">⭐ ${venue.rating}</span>` : ''}
                        ${priceDisplay ? `<span>${priceDisplay}</span>` : ''}
                    </div>
                </div>
                <div class="result-votes">
                    <div class="vote-count">${venue.vote_count}</div>
                    <div class="vote-label">votes</div>
                </div>
            </div>
        `;
    },

    // Utilities
    showAlert(message, type = 'info') {
        // Remove existing alerts
        document.querySelectorAll('.alert-toast').forEach(el => el.remove());

        const alert = document.createElement('div');
        alert.className = `alert alert-${type} alert-toast`;
        alert.style.cssText = 'position: fixed; top: 80px; right: 20px; z-index: 1001; max-width: 400px; animation: slideIn 0.3s ease;';
        alert.textContent = message;

        document.body.appendChild(alert);

        setTimeout(() => {
            alert.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => alert.remove(), 300);
        }, 4000);
    },

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
};

// Add animation styles
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);

// Initialize app when DOM is ready
document.addEventListener('DOMContentLoaded', () => App.init());
