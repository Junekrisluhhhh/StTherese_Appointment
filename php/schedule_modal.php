<?php
// schedule_modal.php - Complete Schedule Modal with CSS, JS, and PHP logic
// Include database connection if not already included
if (!isset($conn)) {
    require_once __DIR__ . '/db.php';
}

// Determine user role for permission control
$userRole = isset($_SESSION['user']['role']) ? strtolower($_SESSION['user']['role']) : 'user';
$canEdit = ($userRole === 'staff');

// Handle save action (POST request from staff)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $canEdit) {
    $action = $_POST['action'];
    
    if ($action === 'save_schedule') {
        $service = $_POST['service'] ?? '';
        $days = $_POST['days'] ?? '';
        $times = $_POST['times'] ?? '';
        $minAdvance = $_POST['min_advance'] ?? '';
        $scheduleId = $_POST['schedule_id'] ?? null;

        if (!empty($service) && !empty($days) && !empty($times)) {
            if ($scheduleId && $scheduleId !== '') {
                // Update existing
                $stmt = $conn->prepare("UPDATE service_schedules SET days=?, times=?, min_advance=? WHERE id=? AND service=?");
                $stmt->bind_param("sssiss", $days, $times, $minAdvance, $scheduleId, $service);
            } else {
                // Insert new
                $stmt = $conn->prepare("INSERT INTO service_schedules (service, days, times, min_advance, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("ssss", $service, $days, $times, $minAdvance);
            }
            $stmt->execute();
            $_SESSION['success'] = $scheduleId ? 'Schedule updated' : 'Schedule added';
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    } elseif ($action === 'delete_schedule') {
        $service = $_POST['service'] ?? '';
        if (!empty($service)) {
            $stmt = $conn->prepare("DELETE FROM service_schedules WHERE service=?");
            $stmt->bind_param("s", $service);
            $stmt->execute();
            $_SESSION['success'] = 'Schedule deleted successfully';
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Fetch schedules from database
$schedules = [];
$scheduleTableCheck = $conn->query("SHOW TABLES LIKE 'service_schedules'");
if ($scheduleTableCheck && $scheduleTableCheck->num_rows > 0) {
    $serviceColumnCheck = $conn->query("SHOW COLUMNS FROM service_schedules LIKE 'service'");
    $orderBy = ($serviceColumnCheck && $serviceColumnCheck->num_rows > 0) ? 'service' : 'id';

    $res = $conn->query("SELECT * FROM service_schedules ORDER BY " . $orderBy . " ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            if (isset($row['service'])) {
                $schedules[$row['service']] = $row;
            } else {
                $schedules['service_' . ($row['id'] ?? count($schedules))] = $row;
            }
        }
    }
}

// Default schedule if no database records
$defaultSchedules = [
    'Holy Mass' => [
        'days' => 'Mon-Fri, Sat, Sun',
        'times' => 'Mon-Fri: 6:30 AM, 12:15 PM, 5:30 PM | Sat: 6:30 AM, 5:30 PM | Sun: 5:30, 7:00, 9:00, 10:30 AM, 2:30, 4:00, 5:30, 7:00 PM',
        'min_advance' => 'N/A'
    ],
    'Wedding' => [
        'days' => 'Monday to Sunday',
        'times' => '9:00 AM, 10:30 AM, 1:00 PM, 2:30 PM, 4:00 PM',
        'min_advance' => '3 weeks'
    ],
    'Funeral' => [
        'days' => 'Mon - Sun (Sun limited)',
        'times' => 'Mon-Sat: 9:00, 10:00, 11:00 AM, 1:00, 2:00, 3:00 PM | Sun: 12:00, 12:45, 1:30 PM',
        'min_advance' => 'N/A'
    ],
    'Blessing' => [
        'days' => 'Mon - Sun',
        'times' => '9:00 AM - 4:00 PM (Hourly)',
        'min_advance' => '3 weeks'
    ],
    'Baptism - Regular' => [
        'days' => 'Sunday only',
        'times' => '8:30 AM, 9:30 AM, 10:30 AM, 11:30 AM',
        'min_advance' => 'N/A'
    ],
    'Baptism - Special' => [
        'days' => 'Mon - Sun',
        'times' => '9:00 AM, 10:00 AM, 11:00 AM, 2:00 PM, 3:00 PM, 4:00 PM',
        'min_advance' => 'N/A'
    ],
    'Pre-Cana Seminar' => [
        'days' => '2nd & 4th Saturday',
        'times' => '7:00 AM - 5:00 PM',
        'min_advance' => '10 Couples per day'
    ]
];

// Merge database schedules with defaults
foreach ($defaultSchedules as $service => $data) {
    if (!isset($schedules[$service])) {
        $schedules[$service] = $data;
    }
}
?>

<!-- Complete Schedule Modal with CSS & JS -->
<style>
/* Schedule Overlay Complete Styling from layout.php */
.schedule-overlay {
    display: none; /* Switch to 'flex' via JS to show */
    position: fixed;
    top: 0; left: 0;
    width: 100vw; height: 100vh;
    background: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
    z-index: 3000;
    justify-content: center; 
    align-items: center;
}

/* Support for .active class used by index.php and user_dashboard.php */
.schedule-overlay.active {
    display: flex !important;
}

.schedule-card {
    background-color: #fffffff2;
    width: 90%; 
    max-width: 1000px;
    height: auto; 
    max-height: 90vh;
    border-radius: 30px;
    position: relative;
    padding: 40px;
    box-shadow: 0 20px 40px rgba(0,0,0,0.5);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.close-sched {
    position: absolute;
    top: 20px; right: 25px;
    font-size: 35px;
    color: #d9534f;
    cursor: pointer;
    border: none;
    background: none;
    padding: 0;
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
    z-index: 10;
}

.close-sched:hover {
    transform: scale(1.2) rotate(90deg);
    color: #c9423f;
}

.close-sched:active {
    transform: scale(1.1);
}

.sched-title {
    text-align: center;
    font-weight: 900;
    font-size: 30px;
    letter-spacing: 5px;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.sched-separator {
    width: 400px; height: 3px;
    background: #000;
    margin: 0 auto 30px;
}

.sched-scroll-container {
    flex: 1;
    overflow-y: auto;
    padding-right: 15px;
    margin-top: 10px;
}

.sched-scroll-container::-webkit-scrollbar {
    width: 6px;
}

.sched-scroll-container::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}

.sched-scroll-container::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 10px;
}

.sched-scroll-container::-webkit-scrollbar-thumb:hover {
    background: #555;
}

.sched-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    align-items: start;
}

.sched-box {
    background: #fff;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 8px 8px 0px rgba(0,0,0,0.1);
    border: 1px solid #ddd;
    height: 200px; 
    display: flex;
    flex-direction: column;
}

.sched-box h3 {
    font-size: 18px;
    margin: 0 0 15px 0;
    padding-bottom: 0;
    border-bottom: none;
    font-weight: 900;
    text-transform: uppercase;
    text-align: center;
    letter-spacing: 1.5px;
}

.sched-item {
    font-size: 14px;
    margin: 6px 0;
    display: flex;
    justify-content: flex-start;
    line-height: 1.4;
    align-items: flex-start;
}

.sched-item strong {
    font-weight: 900;
    min-width: 95px; 
    display: inline-block;
    flex-shrink: 0;
}

.sched-item span {
    font-weight: 500;
    padding-left: 5px;
    word-break: keep-all;
}

.sched-footer-name {
    position: absolute;
    bottom: 5px; left: 0; width: 100%;
    text-align: center;
    font-family: 'Georgia', serif;
    font-style: italic;
    font-size: 24px;
}

.mass-sched {
    grid-column: span 3;
    height: auto !important;
    background: #f9f9f9;
    border: 2px solid #000;
}

.mass-columns {
    display: grid;
    grid-template-columns: repeat(3, 1fr); 
    gap: 20px;
    text-align: center;
    justify-content: center; 
    align-items: start;
    padding: 20px 0;
}

.mass-col {
    display: flex;
    flex-direction: column;
    align-items: center; 
    justify-content: center; 
}

.mass-col strong {
    display: block; 
    color: #1a4a72;
    margin-bottom: 15px;
    font-size: 22px;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: 2px;
}

.mass-col span, 
.mass-col .sun-times {
    font-size: 20px;
    line-height: 1.8;
    font-weight: 600;
    color: #000;
    display: block;
    text-align: center;
}

.sun-times {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
}

.sun-times strong {
    font-size: 18px;
    color: #444;
    margin-bottom: 0;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.mass-col small {
    color: #d9534f;
    font-weight: 800;
    font-size: 14px;
    margin-left: 5px;
}

.btn-edit-schedule {
    background: #1a4a72;
    color: #fff;
    border: none;
    padding: 14px 26px;
    border-radius: 14px;
    font-weight: 900;
    font-size: 14px;
    cursor: pointer;
    text-transform: uppercase;
    margin: 20px auto 10px;
    display: block;
    box-shadow: 0 5px 10px rgba(0,0,0,0.2);
}

.btn-edit-schedule:hover {
    background: #163a58;
    transform: translateY(-1px);
}

/* Action Buttons for each schedule card */
.sched-action-btn {
    padding: 8px 15px;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    font-size: 12px;
    cursor: pointer;
    text-transform: uppercase;
    transition: 0.2s;
}

.edit-btn {
    background: #0066cc;
    color: #fff;
}

.edit-btn:hover {
    background: #0052a3;
    transform: scale(1.05);
}

.delete-btn {
    background: #d9534f;
    color: #fff;
}

.delete-btn:hover {
    background: #c9423f;
    transform: scale(1.05);
}

/* Form styling for edit modal */
.sched-form-group {
    margin-bottom: 20px;
    text-align: left;
}

.sched-form-group label {
    display: block;
    font-weight: 900;
    margin-bottom: 8px;
    color: #333;
    font-size: 14px;
}

.sched-form-group input,
.sched-form-group select,
.sched-form-group textarea {
    width: 100%;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 14px;
    box-sizing: border-box;
}

.sched-form-group textarea {
    resize: vertical;
    min-height: 80px;
}

.sched-form-group input:focus,
.sched-form-group select:focus,
.sched-form-group textarea:focus {
    outline: none;
    border-color: #1a4a72;
    box-shadow: 0 0 5px rgba(26, 74, 114, 0.3);
}

@media (max-width: 1200px) {
    .sched-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    .mass-sched {
        grid-column: span 2;
    }
}

@media (max-width: 768px) {
    .sched-grid {
        grid-template-columns: 1fr;
    }
    .mass-sched {
        grid-column: span 1;
    }
    .schedule-card {
        width: 95%;
        padding: 20px;
    }
    .mass-columns {
        grid-template-columns: 1fr;
    }
}
</style>

<!-- SCHEDULE MODAL HTML -->
<div id="scheduleOverlay" class="schedule-overlay">
    <div class="schedule-card">
        <button type="button" class="close-sched" onclick="closeScheduleModalBefore()">&times;</button>
        <h2 class="sched-title">Fixed Service Schedule</h2>
        <div class="sched-separator"></div>

        <div class="sched-scroll-container">
            <div class="sched-grid">
                <div class="sched-box mass-sched">
                    <h3>Holy Mass</h3>
                    <div class="mass-columns">
                        <div class="mass-col">
                            <p><strong>Mon - Fri</strong></p>
                            <span>6:30 AM <small>(FB)</small></span><br>
                            <span>12:15 PM</span><br>
                            <span>5:30 PM</span>
                        </div>
                        <div class="mass-col">
                            <p><strong>Saturday</strong></p>
                            <span>6:30 AM <small>(FB)</small></span><br>
                            <span>5:30 PM</span>
                        </div>
                        <div class="mass-col">
                            <p><strong>Sunday</strong></p>
                            <div class="sun-times">
                                <strong>AM:</strong> 5:30, 7:00 <small>(FB)</small>, 9:00, 10:30<br>
                                <strong>PM:</strong> 2:30, 4:00 <small>(FB)</small>, 5:30, 7:00
                            </div>
                        </div>
                    </div>
                    <?php if ($canEdit): ?>
                    <div class="sched-card-actions" style="margin-top: 10px; display: flex; gap: 8px; justify-content: center;">
                        <button class="sched-action-btn edit-btn" onclick="editScheduleCard('Holy Mass', '<?php echo htmlspecialchars(json_encode(['days' => 'Mon-Fri: 6:30 AM, 12:15 PM, 5:30 PM | Sat: 6:30 AM, 5:30 PM | Sun: 5:30, 7:00, 9:00, 10:30 AM, 2:30, 4:00, 5:30, 7:00 PM', 'times' => '', 'min_advance' => 'N/A'])); ?>')">Edit</button>
                    </div>
                    <?php endif; ?>
                </div>

                <?php foreach ($defaultSchedules as $service => $data): 
                    if ($service === 'Holy Mass') continue;
                    $displayDays = isset($data['days']) ? htmlspecialchars($data['days']) : '';
                    $displayTimes = isset($data['times']) ? htmlspecialchars($data['times']) : '';
                    $displayMinAdv = isset($data['min_advance']) ? htmlspecialchars($data['min_advance']) : '';
                ?>
                <div class="sched-box">
                    <h3><?php echo htmlspecialchars($service); ?></h3>
                    <div style="font-size: 13px; flex: 1;">
                        <div class="sched-item"><strong>Days:</strong> <span><?php echo $displayDays; ?></span></div>
                        <div class="sched-item"><strong>Times:</strong> <span><?php echo $displayTimes; ?></span></div>
                        <?php if ($displayMinAdv && $displayMinAdv !== 'N/A'): ?>
                        <div class="sched-item"><strong>Min Advance:</strong> <span><?php echo $displayMinAdv; ?></span></div>
                        <?php endif; ?>
                    </div>
                    <?php if ($canEdit): ?>
                    <div class="sched-card-actions" style="display: flex; gap: 8px; justify-content: center; margin-top: 10px;">
                        <button class="sched-action-btn edit-btn" onclick="editScheduleCard('<?php echo htmlspecialchars($service); ?>', '<?php echo htmlspecialchars(json_encode($data)); ?>')">Edit</button>
                        <button class="sched-action-btn delete-btn" onclick="deleteScheduleCard('<?php echo htmlspecialchars($service); ?>')">Delete</button>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="sched-footer-name">St. Therese of the Child Jesus</div>
        <div style="text-align: center; margin-top: 15px;">
            <?php if ($canEdit): ?>
            <button class="btn-edit-schedule" onclick="toggleEditSchedule()">+ Add New Schedule</button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Edit Schedule Modal (Staff Only) -->
<?php if ($canEdit): ?>
<div id="editScheduleOverlay" class="schedule-overlay">
    <div class="schedule-card" style="width: 600px;">
        <button type="button" class="close-sched" onclick="toggleEditSchedule()">&times;</button>
        <h2 class="sched-title">Schedule Form</h2>
        <div class="sched-separator"></div>

        <form method="POST" style="padding: 20px;">
            <input type="hidden" name="action" value="save_schedule">
            <input type="hidden" name="schedule_id" id="scheduleId">

            <div class="sched-form-group">
                <label for="serviceSelect">Service:</label>
                <select name="service" id="serviceSelect" required>
                    <option value="">Select Service</option>
                    <?php foreach ($defaultSchedules as $service => $data): ?>
                    <option value="<?php echo htmlspecialchars($service); ?>"><?php echo htmlspecialchars($service); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="sched-form-group">
                <label for="daysInput">Days:</label>
                <input type="text" name="days" id="daysInput" placeholder="e.g., Monday to Sunday" required>
            </div>

            <div class="sched-form-group">
                <label for="timesInput">Times:</label>
                <textarea name="times" id="timesInput" placeholder="e.g., 9:00 AM, 10:30 AM, 1:00 PM, 2:30 PM, 4:00 PM" required></textarea>
            </div>

            <div class="sched-form-group">
                <label for="minAdvanceInput">Min Advance (Optional):</label>
                <input type="text" name="min_advance" id="minAdvanceInput" placeholder="e.g., 3 weeks">
            </div>

            <div style="display: flex; gap: 10px; margin-top: 20px;">
                <button type="submit" class="btn-edit-schedule" style="flex: 1;">+ ADD SCHEDULE</button>
                <button type="button" class="btn-edit-schedule" style="flex: 1; background: #d9534f;" onclick="toggleEditSchedule()">CANCEL</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- SCHEDULE JAVASCRIPT -->
<script>
function toggleScheduleModal() {
    const overlay = document.getElementById('scheduleOverlay');
    if (overlay) {
        const isOpen = overlay.classList.toggle('active');
        overlay.style.display = isOpen ? 'flex' : 'none';
    }
}

function toggleEditSchedule() {
    const overlay = document.getElementById('editScheduleOverlay');
    if (overlay) {
        const isOpen = overlay.classList.toggle('active');
        overlay.style.display = isOpen ? 'flex' : 'none';
    }
}


// Close button handler - works for both schedule overlays
function closeScheduleModalBefore() {
    // Hide the schedule overlay
    const scheduleOverlay = document.getElementById('scheduleOverlay');
    if (scheduleOverlay) {
        scheduleOverlay.classList.remove('active');
        scheduleOverlay.style.display = '';
    }

    // For user dashboard: show welcome-section and book-now-container again
    const welcomeSection = document.querySelector('.welcome-section');
    if (welcomeSection) welcomeSection.style.display = '';
    const bookNow = document.querySelector('.book-now-container');
    if (bookNow) bookNow.style.display = '';

    // Remove overlay blur if present
    document.body.classList.remove('overlay-active');
}

// Edit Schedule Card - Populate form with existing schedule data
function editScheduleCard(serviceName, dataJson) {
    try {
        const data = typeof dataJson === 'string' ? JSON.parse(dataJson) : dataJson;
        document.getElementById('serviceSelect').value = serviceName;
        document.getElementById('daysInput').value = data.days || '';
        document.getElementById('timesInput').value = data.times || '';
        document.getElementById('minAdvanceInput').value = data.min_advance || '';
        document.getElementById('scheduleId').value = serviceName; // Use service name as ID
        
        const submitBtn = document.querySelector('#editScheduleOverlay button[type="submit"]');
        if (submitBtn) {
            submitBtn.textContent = 'UPDATE SCHEDULE';
        }
        
        toggleEditSchedule();
    } catch (e) {
        console.error('Error parsing schedule data:', e);
    }
}

// Delete Schedule Card
function deleteScheduleCard(serviceName) {
    if (!confirm(`Are you sure you want to delete "${serviceName}" schedule?`)) {
        return;
    }

    const formData = new FormData();
    formData.append('action', 'delete_schedule');
    formData.append('service', serviceName);

    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (response.ok) {
            alert(`"${serviceName}" schedule deleted successfully!`);
            location.reload(); // Reload to reflect changes
        } else {
            alert('Error deleting schedule. Please try again.');
        }
    })
    .catch(error => {
        console.error('Delete error:', error);
        alert('An error occurred while deleting the schedule.');
    });
}

// Reset form when opening for new schedule
function addNewSchedule() {
    document.getElementById('scheduleId').value = '';
    document.getElementById('serviceSelect').value = '';
    document.getElementById('daysInput').value = '';
    document.getElementById('timesInput').value = '';
    document.getElementById('minAdvanceInput').value = '';
    
    const submitBtn = document.querySelector('#editScheduleOverlay button[type="submit"]');
    if (submitBtn) {
        submitBtn.textContent = '+ ADD SCHEDULE';
    }
    
    toggleEditSchedule();
}

// Initialize event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Close overlay when clicking outside the card
    const scheduleOverlay = document.getElementById('scheduleOverlay');
    if (scheduleOverlay) {
        scheduleOverlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
                this.style.display = '';
            }
        });
    }
    
    const editScheduleOverlay = document.getElementById('editScheduleOverlay');
    if (editScheduleOverlay) {
        editScheduleOverlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
                this.style.display = '';
            }
        });
    }

    // Handle form submission for edit/add
    const editForm = document.querySelector('#editScheduleOverlay form');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            const submitBtn = document.querySelector('#editScheduleOverlay button[type="submit"]');
            if (submitBtn) {
                if (submitBtn.textContent.includes('ADD')) {
                    const idInput = document.getElementById('scheduleId');
                    if (!idInput.value) {
                        idInput.value = Date.now().toString();
                    }
                }
            }
        });
    }

    // Attach close button handler to all close buttons
    const closeButtons = document.querySelectorAll('.close-sched');
    closeButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            // Determine which overlay this button belongs to and close it
            const parentOverlay = this.closest('.schedule-overlay');
            if (parentOverlay) {
                parentOverlay.classList.remove('active');
                parentOverlay.style.display = '';
            }
        });
    });
});

// Keyboard shortcut: Press ESC to close any open overlay
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const scheduleOverlay = document.getElementById('scheduleOverlay');
        const editOverlay = document.getElementById('editScheduleOverlay');
        
        if (scheduleOverlay && scheduleOverlay.classList.contains('active')) {
            scheduleOverlay.classList.remove('active');
            scheduleOverlay.style.display = '';
        }
        if (editOverlay && editOverlay.classList.contains('active')) {
            editOverlay.classList.remove('active');
            editOverlay.style.display = '';
        }
    }
});
</script>
