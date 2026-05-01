<?php
/**
 * Plugin Name: Complete Candidate Job Portal with Calendar Scheduling
 * Description: Full-featured job portal with CRUD, Bootstrap design, JS validation, Calendar Scheduling & Contact Forms
 * Version: 1.0.0
 * Author: Your Name
 */

if (!defined('ABSPATH')) exit;

// =================== Enqueue Bootstrap & JS ===================


add_action('admin_enqueue_scripts', function($hook_suffix) {
    // Get the current screen object
    $screen = get_current_screen();


    if (strpos($screen->id, 'jobs-manager') !== false || strpos($screen->id, 'employers') !== false) {
      
        wp_enqueue_style('bootstrap-css', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css');

       
        wp_enqueue_script('bootstrap-js', 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js', [], false, true);

       
        wp_enqueue_script('jobportal-js', plugin_dir_url(__FILE__) . 'jobportal.js', ['jquery'], false, true);
    }
});



// add_action('init', function() {
//     global $wpdb;
//    $meetings_table_employer = $wpdb->prefix . 'employer_meeting_bookings';
 
//   $wpdb->query("DROP TABLE IF EXISTS $meetings_table_employer");

// });

// =================== On Activation → Create Tables ===================
register_activation_hook(__FILE__, 'jm_create_tables');
function jm_create_tables() {
    global $wpdb;
    
    // Jobs Table
    $jobs_table = $wpdb->prefix . 'jobs';
    $charset_collate = $wpdb->get_charset_collate();

    $sql1 = "CREATE TABLE IF NOT EXISTS $jobs_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        company_name varchar(255) NOT NULL,
        company_logo varchar(255) DEFAULT '' NOT NULL,
        job_title varchar(255) NOT NULL,
        job_location varchar(255) NOT NULL,
        job_type varchar(100) NOT NULL,
        department varchar(100) DEFAULT '' NOT NULL,
        salary_range varchar(100) DEFAULT '' NOT NULL,
        job_description longtext NOT NULL,
        key_skills text DEFAULT '' NOT NULL,
        application_deadline date DEFAULT NULL,
        status varchar(20) DEFAULT 'Active',
        openings int(11) DEFAULT 1,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    // Job Applications Table
    $applications_table = $wpdb->prefix . 'job_applications';
    $sql2 = "CREATE TABLE IF NOT EXISTS $applications_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        job_id mediumint(9) NOT NULL,
        name varchar(255) NOT NULL,
        email varchar(255) NOT NULL,
        contact varchar(50) NOT NULL,
        file1 varchar(255) DEFAULT '',
        file2 varchar(255) DEFAULT '',
        file3 varchar(255) DEFAULT '',
        file4 varchar(255) DEFAULT '',
        applied_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    // Meeting Bookings Table
    $meetings_table = $wpdb->prefix . 'meeting_bookings';
    $sql3 = "CREATE TABLE IF NOT EXISTS $meetings_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        job_id mediumint(9) NOT NULL,
        name varchar(255) NOT NULL,
        email varchar(255) NOT NULL,
        phone varchar(50) NOT NULL,
        meeting_date date NOT NULL,
        meeting_time time NOT NULL,
        message text DEFAULT '',
        status varchar(20) DEFAULT 'scheduled',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    // Contact Form Submissions Table
    $contacts_table = $wpdb->prefix . 'contact_submissions';
    $sql4 = "CREATE TABLE IF NOT EXISTS $contacts_table (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        job_id mediumint(9) NOT NULL,
        name varchar(255) NOT NULL,
        email varchar(255) NOT NULL,
        phone varchar(50) NOT NULL,
        inquiry_type varchar(100) NOT NULL,
        message text DEFAULT '',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

    $meetings_table_employer = $wpdb->prefix . 'employer_meeting_bookings';
    $sql5 = "CREATE TABLE IF NOT EXISTS $meetings_table_employer (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        job_id mediumint(9) NOT NULL,
        employer_meeting_name varchar(255) NOT NULL,
        employer_meeting_email varchar(255) NOT NULL,
        employer_meeting_phone varchar(50) NOT NULL,
        employer_meeting_date date NOT NULL,
        employer_meeting_time time NOT NULL,
        employer_meeting_message text DEFAULT '',
        service_type varchar(255) NOT NULL,
        file1 varchar(255) DEFAULT '',
        file2 varchar(255) DEFAULT '',
        file3 varchar(255) DEFAULT '',
        status varchar(20) DEFAULT 'scheduled',
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";


    $contact_table_employer = $wpdb->prefix . "employer_contact_bookings";

    $sql6 = "CREATE TABLE IF NOT EXISTS $contact_table_employer (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            employer_name varchar(255) NOT NULL,
            employer_email varchar(255) NOT NULL,
            employer_phone varchar(255) NOT NULL,
            service_type varchar(255) NOT NULL,
            file1 varchar(255) DEFAULT '',
            file2 varchar(255) DEFAULT '',
            file3 varchar(255) DEFAULT '',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql1);
    dbDelta($sql2);
    dbDelta($sql3);
    dbDelta($sql4);
    dbdelta($sql5);
    dbdelta($sql6);
}




// =================== Add Employer Menu ==========
add_action('admin_menu','jm_employer_menu');

function EmployerPortal() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'employer_meeting_bookings';

    $total_applications = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");

    
    $today_applications = $wpdb->get_var(
        $wpdb->prepare("SELECT COUNT(*) FROM $table_name WHERE DATE(created_at) = %s", date('Y-m-d'))
    );

    ?>
    <style>
        .total_app_wrap .card {
            box-shadow: rgba(149, 157, 165, 0.2) 0px 8px 24px !important;
            border-radius: 10px;
            border: 0;
            padding: 10px;
                border-bottom: 2px solid #e53123;
        }
        .total_app_wrap img {
            width: 100%;
            max-width: 50px;
            margin-right: 10px;
        }
        .card_content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 10px;
            margin-bottom: -30px;
        }
    </style>
    <div class="container mt-4 total_app_wrap">
        <div class="row">
            <!-- Total Applications -->
            <div class="col-md-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <img src="/wp-content/uploads/2025/09/icon-5.png" alt="icon">
                        <div class="card_content">
                             <p class="card-text display-6 fw-bold"><?php echo esc_html($total_applications); ?>
                        <span><h5 class="card-title"> Total Applications</h5></span>
                        </p>
                        </div>
                        
                    </div>
                </div>
            </div>

            <!-- Today’s Applications -->
            <div class="col-md-3">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                         <img src="/wp-content/uploads/2025/09/icon-6.png" alt="icon">
                         <div class="card_content">
                             <p class="card-text display-6 fw-bold"><?php echo esc_html($today_applications); ?>
                    <span><h5 class="card-title"> Today’s Applications</h5></span>
                    </p>
                         </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}


// Get Details (View)
add_action('wp_ajax_get_application', function() {
    global $wpdb;
    $id = intval($_GET['id']);
    $table_name = $wpdb->prefix . 'employer_meeting_bookings';
    $data = $wpdb->get_row("SELECT * FROM $table_name WHERE id = $id", ARRAY_A);
    echo json_encode($data);
    wp_die();
});

// Update Status
add_action('wp_ajax_update_status', function() {
    global $wpdb;
    $id = intval($_POST['id']);
    $status = sanitize_text_field($_POST['status']);
    $table_name = $wpdb->prefix . 'employer_meeting_bookings';
    $wpdb->update($table_name, ['status' => $status], ['id' => $id]);
    echo 'updated';
    wp_die();
});

// Delete Entry
add_action('wp_ajax_delete_application', function() {
    global $wpdb;
    $id = intval($_POST['id']);
    $table_name = $wpdb->prefix . 'employer_meeting_bookings';
    $wpdb->delete($table_name, ['id' => $id]);
    echo 'deleted';
    wp_die();
});


function employer_applications(){
    global $wpdb;
    $table_name = $wpdb->prefix . 'employer_meeting_bookings';
    // $data = $wpdb->get_results("SELECT employer_meeting_name, employer_meeting_email, employer_meeting_phone, employer_meeting_date, employer_meeting_time, employer_meeting_message, status, id FROM $table_name");

    $data = $wpdb->get_results("
    SELECT employer_meeting_name, employer_meeting_email, employer_meeting_phone, 
           employer_meeting_date, employer_meeting_time, employer_meeting_message, 
           status, id, file1, file2, file3
    FROM $table_name
");

?>
<style>
        .data_table_wrap th{
            background-color: #e53123c4;
            color: #fff;
            border-right: 1px solid #fff;
        }
        .data_table_wrap td a{
            color: #e53123 !important;
        }
        .data_table_wrap .btn.btn-sm.btn-primary {
            background: #dcb104ff;
            color: #fff;
            font-weight: 500;
            margin-right: 10px;
            border: 0 !important;
        }
        .data_table_wrap span.badge.bg-secondary {
            background-color: #0080002b !important;
            padding: 10px;
            color: green;
        }
        .data_table_wrap thead{
            border: 0 !important;
        }
        .data_table_wrap td{
            font-size: 15px;
            color: #3c3c3c !important;
            padding: 15px !important;
        }
</style>
<div class="min-h-screen bg-gray-50 py-8">
    <div class="max-w-8xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Employer Applications</h1>
            <p class="mt-2 text-sm text-gray-500">Manage and track employer meeting bookings</p>
        </div>

        <!-- Search Section -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <div class="flex flex-col sm:flex-row gap-4">
                <div class="flex-1">
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-2">Search Applications</label>
                    <input type="text" id="search" placeholder="Search by name, email, or phone..." class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>
        </div>

        <!-- Table Container -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 data_table_wrap">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employer Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employer Email</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employer Number</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Meeting Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($data as $row): 
                            $statusClass = '';
                            switch($row->status) {
                                case 'Pending':
                                    $statusClass = 'bg-yellow-100 text-yellow-800';
                                    break;
                                case 'Meeting Completed':
                                    $statusClass = 'bg-green-100 text-green-800';
                                    break;
                                case 'Canceled':
                                    $statusClass = 'bg-red-100 text-red-800';
                                    break;
                                default:
                                    $statusClass = 'bg-gray-100 text-gray-800';
                            }
                        ?>
                        <tr id="row-<?php echo $row->id; ?>" class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900"><?php echo esc_html($row->employer_meeting_name); ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo esc_html($row->employer_meeting_email); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo esc_html($row->employer_meeting_phone); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo esc_html($row->employer_meeting_date); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo esc_html($row->employer_meeting_time); ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo $statusClass; ?>" id="status-<?php echo $row->id; ?>">
                                    <?php echo esc_html($row->status); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="flex space-x-2">
                                    <button class="view-btn inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-lg shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors" data-id="<?php echo $row->id; ?>">
                                        View
                                    </button>
                                    <button class="update-btn inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-lg shadow-sm text-white bg-yellow-600 hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500 transition-colors" data-id="<?php echo $row->id; ?>">
                                        Update
                                    </button>
                                    <button class="delete-btn inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-lg shadow-sm text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors" data-id="<?php echo $row->id; ?>">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Empty State -->
            <?php if (empty($data)): ?>
            <div class="text-center py-12">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">No applications</h3>
                <p class="mt-1 text-sm text-gray-500">Get started by adding your first application.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <div class="flex items-center justify-between border-t border-gray-200 bg-white px-4 py-3 sm:px-6 mt-4">
            <div class="flex-1 flex justify-between sm:hidden">
                <button class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Previous</button>
                <button class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Next</button>
            </div>
            <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm text-gray-700">
                        Showing <span class="font-medium"><?php echo min(1, count($data)); ?></span> to <span class="font-medium"><?php echo count($data); ?></span> of <span class="font-medium"><?php echo count($data); ?></span> results
                    </p>
                </div>
                <div>
                    <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                        <button class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">Previous</button>
                        <button class="relative inline-flex items-center px-3 py-2 border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50 z-10">1</button>
                        <button class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">Next</button>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <!-- View Modal -->
    <div class="fixed inset-0 bg-gray-600 bg-opacity-60 overflow-y-auto h-full w-full hidden transition-opacity duration-300" id="viewModal">
        <div class="relative top-20 mx-auto p-6 border w-11/12 md:w-3/4 lg:w-1/2 shadow-2xl rounded-xl bg-white transform transition-all duration-300 scale-95">
            <div class="relative">
                <div class="flex items-center justify-between border-b border-gray-200 pb-4">
                    <h3 class="text-2xl font-semibold text-gray-900">Application Details</h3>
                    <button class="text-gray-500 hover:text-gray-700 transition-colors focus:outline-none" onclick="closeViewModal()">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="mt-6 px-6 py-4 bg-gray-50 rounded-lg" id="viewModalBody">
                    <!-- Content loaded via JS -->
                </div>
                <div class="mt-6 flex justify-end">
                    <button class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors" onclick="closeViewModal()">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Update Modal -->
    <div class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden" id="updateModal">
        <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
            <div class="mt-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-medium text-gray-900">Update Meeting Status</h3>
                    <div class="flex items-center space-x-2">
                        <button class="text-gray-400 hover:text-gray-600" onclick="closeUpdateModal()">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
                <form id="updateForm" class="mt-4 space-y-4">
                    <input type="hidden" name="id" id="updateId">
                    <div>
                        <label for="statusSelect" class="block text-sm font-medium text-gray-700">Select Meeting Status</label>
                        <select class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm" name="status" id="statusSelect" required>
                            <option value="">Select Status</option>
                            <option value="Pending">Pending</option>
                            <option value="Meeting Completed">Meeting Completed</option>
                            <option value="Canceled">Canceled</option>
                        </select>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500" onclick="closeUpdateModal()">Cancel</button>
                        <button type="submit" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal functions
        window.closeViewModal = function() {
            document.getElementById('viewModal').classList.add('hidden');
        };
        
        window.closeUpdateModal = function() {
            document.getElementById('updateModal').classList.add('hidden');
        };

        // View Button
        document.querySelectorAll('.view-btn').forEach(button => {
            button.addEventListener('click', function() {
                const id = this.dataset.id;
                fetch(`<?php echo admin_url('admin-ajax.php'); ?>?action=get_application&id=${id}`)
                    .then(res => res.json())
                    .then(data => {
                        let html = `<div class="space-y-4">`;
                        const fields = {
                            'employer_meeting_name': 'Employer Name',
                            'employer_meeting_email': 'Employer Email',
                            'employer_meeting_phone': 'Employer Number',
                            'employer_meeting_date': 'Date',
                            'employer_meeting_time': 'Time',
                            'employer_meeting_message': 'Employer Message',
                            'status': 'Meeting Status',
                            'file1': 'Attachment 1',
                            'file2': 'Attachment 2',
                            'file3': 'Attachment 3'
                        };

                        for (const key in fields) {
                        if (data[key]) {
                            if (key.startsWith('file')) {
                                html += `
                                    <div class="flex justify-between py-3 border-b border-gray-100 last:border-b-0">
                                        <span class="text-sm font-semibold text-gray-600">${fields[key]}:</span>
                                        <a href="${data[key]}" target="_blank" class="text-blue-600 hover:underline text-sm font-medium">
                                            Download
                                        </a>
                                    </div>
                                `;
                            } else {
                                html += `
                                    <div class="flex justify-between py-3 border-b border-gray-100 last:border-b-0">
                                        <span class="text-sm font-semibold text-gray-600">${fields[key]}:</span>
                                        <span class="text-sm text-gray-800 font-medium">${data[key]}</span>
                                    </div>
                                `;
                            }
                        }
                    }

                        html += `</div>`;
                        document.getElementById('viewModalBody').innerHTML = html;
                        document.getElementById('viewModal').classList.remove('hidden');
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        document.getElementById('viewModalBody').innerHTML = '<p class="text-red-600 font-medium">Error loading data</p>';
                        document.getElementById('viewModal').classList.remove('hidden');
                    });
            });
        });

        // Update Button
        document.querySelectorAll('.update-btn').forEach(button => {
            button.addEventListener('click', function() {
                const id = this.dataset.id;
                document.getElementById('updateId').value = id;
                document.getElementById('updateModal').classList.remove('hidden');
            });
        });

        // Submit Update Form
        document.getElementById('updateForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            fetch(`<?php echo admin_url('admin-ajax.php'); ?>`, {
                method: 'POST',
                body: new URLSearchParams([...formData, ['action', 'update_status']])
            })
            .then(res => res.text())
            .then(response => {
                const id = formData.get('id');
                const status = formData.get('status');
                if (status) {
                    const statusElement = document.getElementById('status-' + id);
                    statusElement.innerText = status;
                    
                    // Update status badge classes
                    statusElement.className = 'inline-flex px-2 py-1 text-xs font-semibold rounded-full';
                    if (status === 'Pending') {
                        statusElement.className += ' bg-yellow-100 text-yellow-800';
                    } else if (status === 'Meeting Completed') {
                        statusElement.className += ' bg-green-100 text-green-800';
                    } else if (status === 'Canceled') {
                        statusElement.className += ' bg-red-100 text-red-800';
                    } else {
                        statusElement.className += ' bg-gray-100 text-gray-800';
                    }
                    
                    // Show success message
                    showToast('Status updated successfully!', 'success');
                }
                document.getElementById('updateModal').classList.add('hidden');
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error updating status', 'error');
            });
        });

        // Delete Button
        document.querySelectorAll('.delete-btn').forEach(button => {
            button.addEventListener('click', function() {
                if (!confirm("Are you sure you want to delete this entry? This action cannot be undone.")) return;
                const id = this.dataset.id;
                fetch(`<?php echo admin_url('admin-ajax.php'); ?>`, {
                    method: 'POST',
                    body: new URLSearchParams({ action: 'delete_application', id })
                })
                .then(res => res.text())
                .then(response => {
                    document.getElementById('row-' + id).remove();
                    showToast('Application deleted successfully!', 'success');
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Error deleting application', 'error');
                });
            });
        });

        // Toast notification function
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg text-white ${
                type === 'success' ? 'bg-green-500' : 'bg-red-500'
            } transform translate-x-full transition-transform duration-300`;
            toast.innerHTML = `
                <div class="flex items-center">
                    <div class="mr-2">${type === 'success' ? '✅' : '❌'}</div>
                    <span>${message}</span>
                </div>
            `;
            document.body.appendChild(toast);
            
            // Animate in
            setTimeout(() => toast.classList.remove('translate-x-full'), 100);
            
            // Animate out after 3 seconds
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => document.body.removeChild(toast), 300);
            }, 3000);
        }

        // Search functionality
        document.getElementById('search').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const name = row.querySelector('td:nth-child(1)').textContent.toLowerCase();
                const email = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
                const phone = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
                if (name.includes(searchTerm) || email.includes(searchTerm) || phone.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
    </script>
</div>

<?php
}





add_shortcode("add_meeting_employer_form", "add_meeting_employer_form");


/*
function add_meeting_employer_form() {
    ?>
    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        
        .calendar-container {
            max-width: 600px;
            margin: 2rem auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
        }
        .calendar-header {
            background: linear-gradient(90deg, #3b82f6, #60a5fa);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .calendar-body {
            padding: 2rem;
            background: #f9fafb;
            min-height: 300px;
        }
        .step {
            display: none;
        }
        .step.active {
            display: block;
            animation: fadeIn 0.5s ease-in;
        }
       
        .custom-date-picker {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.5rem;
            text-align: center;
        }
        .calendar-day {
            padding: 0.5rem;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .calendar-day:hover {
            background: #e5e7eb;
        }
        .calendar-day.selected {
            background: #3b82f6;
            color: white;
        }
        .calendar-day.disabled {
            color: #d1d5db;
            cursor: not-allowed;
        }
        .calendar-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .calendar-nav button {
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            color: #3b82f6;
        }
        .calendar-nav button:hover {
            color: #2563eb;
        }
        .time-slots-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 0.75rem;
        }
        .time-slot {
            position: relative;
        }
        .time-slot input[type="radio"] {
            display: none;
        }
        .time-slot label {
            display: block;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #ffffff;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .time-slot label:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .time-slot input:checked + label {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }
        .calendar-input {
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .calendar-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            outline: none;
        }
        .invalid-feedback {
            display: none;
            font-size: 0.85rem;
            color: #dc2626;
            margin-top: 0.25rem;
        }
        .was-validated .form-control:invalid,
        .was-validated .calendar-input:invalid {
            border-color: #dc2626;
            background-image: none;
        }
        .was-validated .form-control:invalid ~ .invalid-feedback,
        .was-validated .calendar-input:invalid ~ .invalid-feedback {
            display: block;
        }
        .was-validated .time-slots-section:invalid .invalid-feedback {
            display: block !important;
        }
        .alert-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            padding: 1rem;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
        }
        .btn-primary {
            background: #3b82f6;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            transition: background 0.3s ease, transform 0.2s ease;
        }
        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #6b7280;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            color: white;
            transition: background 0.3s ease, transform 0.2s ease;
        }
        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-2px);
        }
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            gap: 1rem;
            padding: 1rem;
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }
        .step-indicator div {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #d1d5db;
            transition: background 0.3s ease;
        }
        .step-indicator div.active {
            background: #3b82f6;
        }
    </style>
</head>
<body>
    <div id="calendarWrapper" class="calendar-container fade-in">
        <form id="scheduleForm" method="post" class="needs-validation" novalidate enctype="multipart/form-data">
            <input type="hidden" name="job_id" value="">
            <input type="hidden" name="employer_meeting_date" id="selectedDate" required>
            <div class="calendar-header">
                <h4 class="text-xl font-semibold">Schedule a Meeting</h4>
                <p class="text-sm opacity-80">Select a date and time for your 30-minute discussion.</p>
            </div>
            <div class="step-indicator">
                <div class="step-dot active" data-step="1"></div>
                <div class="step-dot" data-step="2"></div>
                <div class="step-dot" data-step="3"></div>
            </div>
            <div class="calendar-body">
                <!-- Step 1: Date Selection -->
                <div class="step active" id="step-1">
                    <h5 class="text-lg font-medium text-gray-800 mb-4">Select a Date</h5>
                    <div class="date-picker-section">
                        <label class="form-label text-sm font-medium text-gray-700">Preferred Date *</label>
                        <div class="custom-date-picker">
                            <div class="calendar-nav">
                                <button type="button" id="prevMonth"><i class="bi bi-chevron-left"></i></button>
                                <span id="currentMonthYear" class="font-medium"></span>
                                <button type="button" id="nextMonth"><i class="bi bi-chevron-right"></i></button>
                            </div>
                            <div class="calendar-grid">
                            <div class="font-medium text-gray-600">Sun</div>
                            <div class="font-medium text-gray-600">Mon</div>
                            <div class="font-medium text-gray-600">Tue</div>
                            <div class="font-medium text-gray-600">Wed</div>
                            <div class="font-medium text-gray-600">Thu</div>
                            <div class="font-medium text-gray-600">Fri</div>
                            <div class="font-medium text-gray-600">Sat</div>
                        </div>
                        <div id="calendarDays" class="calendar-grid"></div>

                            <div class="invalid-feedback">Please select a valid future date</div>
                        </div>
                    </div>
                    <div class="flex justify-end mt-6">
                        <button type="button" class="btn btn-primary next-step" data-next="2" disabled>Next <i class="bi bi-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Step 2: Time Slot Selection -->
                <div class="step" id="step-2">
                    <h5 class="text-lg font-medium text-gray-800 mb-4">Select a Time</h5>
                    <div class="time-slots-section">
                        <label class="form-label text-sm font-medium text-gray-700">Preferred Time *</label>
                        <div class="time-slots-grid">
                            <div class="time-slot">
                                <input type="radio" name="employer_meeting_time" value="09:00" id="slot-0900" required>
                                <label for="slot-0900" class="text-gray-700">9:00 AM - 9:30 AM</label>
                            </div>
                            <div class="time-slot">
                                <input type="radio" name="employer_meeting_time" value="09:45" id="slot-0945" required>
                                <label for="slot-0945" class="text-gray-700">9:45 AM - 10:15 AM</label>
                            </div>
                            <div class="time-slot">
                                <input type="radio" name="employer_meeting_time" value="10:30" id="slot-1030" required>
                                <label for="slot-1030" class="text-gray-700">10:30 AM - 11:00 AM</label>
                            </div>
                            <div class="time-slot">
                                <input type="radio" name="employer_meeting_time" value="11:15" id="slot-1115" required>
                                <label for="slot-1115" class="text-gray-700">11:15 AM - 11:45 AM</label>
                            </div>
                            <div class="time-slot">
                                <input type="radio" name="employer_meeting_time" value="14:00" id="slot-1400" required>
                                <label for="slot-1400" class="text-gray-700">2:00 PM - 2:30 PM</label>
                            </div>
                            <div class="time-slot">
                                <input type="radio" name="employer_meeting_time" value="14:45" id="slot-1445" required>
                                <label for="slot-1445" class="text-gray-700">2:45 PM - 3:15 PM</label>
                            </div>
                            <div class="time-slot">
                                <input type="radio" name="employer_meeting_time" value="15:30" id="slot-1530" required>
                                <label for="slot-1530" class="text-gray-700">3:30 PM - 4:00 PM</label>
                            </div>
                            <div class="time-slot">
                                <input type="radio" name="employer_meeting_time" value="16:15" id="slot-1615" required>
                                <label for="slot-1615" class="text-gray-700">4:15 PM - 4:45 PM</label>
                            </div>
                        </div>
                        <div class="invalid-feedback">Please select a time slot</div>
                    </div>
                    <div class="flex justify-between mt-6">
                        <button type="button" class="btn btn-secondary prev-step" data-prev="1">Back <i class="bi bi-arrow-left"></i></button>
                        <button type="button" class="btn btn-primary next-step" data-next="3">Next <i class="bi bi-arrow-right"></i></button>
                    </div>
                </div>

                <!-- Step 3: User Details -->
                <div class="step" id="step-3">
                    <h5 class="text-lg font-medium text-gray-800 mb-4">Your Details</h5>
                    <div class="user-details-section">
                        <div class="mb-4">
                            <label class="form-label text-sm font-medium text-gray-700">Full Name *</label>
                            <input type="text" name="employer_meeting_name" class="form-control calendar-input block w-full border-gray-300 rounded-md p-2" required minlength="2">
                            <div class="invalid-feedback">Please enter your full name (at least 2 characters)</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-sm font-medium text-gray-700">Email *</label>
                            <input type="email" name="employer_meeting_email" class="form-control calendar-input block w-full border-gray-300 rounded-md p-2" required>
                            <div class="invalid-feedback">Please enter a valid email address</div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label text-sm font-medium text-gray-700">Phone Number *</label>
                            <input type="tel" name="employer_meeting_phone" class="form-control calendar-input block w-full border-gray-300 rounded-md p-2" required pattern="^\+?\d{10,15}$">
                            <div class="invalid-feedback">Enter a valid phone number (10-15 digits, optional + prefix)</div>
                        </div>

                        <div class="mb-4">
                            <label for="service_type" class="form-label">Select Service <span class="text-danger">*</span></label>
                            <select class="form-select" id="service_type" name="service_type" required="">
                                <option value="">-- Please choose an option --</option>
                                <option value="schedule intake call">Schedule intake call</option>
                                <option value="full cycle candidate placement">Full-cycle candidate placement</option>
                                <option value="sourced candidate only">Sourced candidate only</option>
                                <option value="question or general">Question or General</option>
                            </select>
                            <div class="invalid-feedback">Please select a service type.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Upload Documents <span class="text-danger">*</span></label>

                            <input type="file" class="form-control mb-2" id="attachment1" name="attachment1" accept=".pdf,.doc,.docx" required="">
                            <div class="invalid-feedback">Please upload the first document (PDF or Word).</div>

                            <input type="file" class="form-control mb-2" id="attachment2" name="attachment2" accept=".pdf,.doc,.docx">
                            <input type="file" class="form-control mb-2" id="attachment3" name="attachment3" accept=".pdf,.doc,.docx">

                            <div class="form-text">Allowed: PDF or Word (up to 3 files, first file is required).</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label text-sm font-medium text-gray-700">Message (Optional)</label>
                            <textarea name="employer_meeting_message" class="form-control calendar-input block w-full border-gray-300 rounded-md p-2" rows="3" placeholder="Any specific topics you'd like to discuss?"></textarea>
                        </div>
                    </div>
                    <div class="flex justify-between mt-6">
                        <button type="button" class="btn btn-secondary prev-step" data-prev="2">Back <i class="bi bi-arrow-left"></i></button>
                        <button type="submit" name="employer_meeting_submit" class="btn btn-primary flex items-center gap-2">
                            <i class="bi bi-calendar-plus"></i> Book Meeting
                        </button>
                    </div>
                </div>
            </div>
            <div class="calendar-footer">
                <div class="alert alert-info flex-1">
                    <i class="bi bi-info-circle"></i> 
                    <strong>Meeting Details:</strong> This will be a 30-minute discussion about the position. You'll receive a confirmation email with meeting details.
                </div>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('scheduleForm');
            const steps = form.querySelectorAll('.step');
            const stepDots = form.querySelectorAll('.step-dot');
            const timeInvalidFeedback = form.querySelector('.time-slots-section .invalid-feedback');
            const selectedDateInput = document.getElementById('selectedDate');
            let currentStep = 1;

            // Function to show a specific step
            function showStep(stepNumber) {
                steps.forEach(step => step.classList.remove('active'));
                stepDots.forEach(dot => dot.classList.remove('active'));
                form.querySelector(`#step-${stepNumber}`).classList.add('active');
                form.querySelector(`.step-dot[data-step="${stepNumber}"]`).classList.add('active');
                currentStep = stepNumber;
            }

            // Custom Date Picker Logic
            const calendarDays = document.getElementById('calendarDays');
            const currentMonthYear = document.getElementById('currentMonthYear');
            const prevMonthBtn = document.getElementById('prevMonth');
            const nextMonthBtn = document.getElementById('nextMonth');
            const nextStepBtn = form.querySelector('.next-step[data-next="2"]');
            let currentDate = new Date();
            let currentMonth = currentDate.getMonth();
            let currentYear = currentDate.getFullYear();

            function renderCalendar() {
                const firstDay = new Date(currentYear, currentMonth, 1).getDay();
                const lastDate = new Date(currentYear, currentMonth + 1, 0).getDate();
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const minDate = new Date(today);
                minDate.setDate(today.getDate() + 1); // Allow dates from tomorrow
                calendarDays.innerHTML = '';

                // Add empty divs for days before the first day of the month
                for (let i = 0; i < firstDay; i++) {
                    const emptyDay = document.createElement('div');
                    calendarDays.appendChild(emptyDay);
                }

                // Add days of the month
                for (let i = 1; i <= lastDate; i++) {
                    const day = document.createElement('div');
                    day.classList.add('calendar-day');
                    day.textContent = i;
                    const date = new Date(currentYear, currentMonth, i);
                    if (date < minDate) {
                        day.classList.add('disabled');
                    } else {
                        day.addEventListener('click', () => {
                            document.querySelectorAll('.calendar-day').forEach(d => d.classList.remove('selected'));
                            day.classList.add('selected');
                            selectedDateInput.value = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
                            nextStepBtn.disabled = false;
                            document.querySelector('.date-picker-section .invalid-feedback').style.display = 'none';
                        });
                    }
                    calendarDays.appendChild(day);
                }

                // Update month and year display
                currentMonthYear.textContent = `${new Date(currentYear, currentMonth).toLocaleString('default', { month: 'long' })} ${currentYear}`;
            }

            // Navigation for previous and next month
            prevMonthBtn.addEventListener('click', () => {
                currentMonth--;
                if (currentMonth < 0) {
                    currentMonth = 11;
                    currentYear--;
                }
                renderCalendar();
            });

            nextMonthBtn.addEventListener('click', () => {
                currentMonth++;
                if (currentMonth > 11) {
                    currentMonth = 0;
                    currentYear++;
                }
                renderCalendar();
            });

            // Initial calendar render
            renderCalendar();

            // Next button click handler
            form.querySelectorAll('.next-step').forEach(button => {
                button.addEventListener('click', () => {
                    const nextStep = button.getAttribute('data-next');
                    let isValid = true;

                    if (currentStep === 1) {
                        if (!selectedDateInput.value) {
                            document.querySelector('.date-picker-section .invalid-feedback').style.display = 'block';
                            isValid = false;
                        }
                    } else if (currentStep === 2) {
                        const timeSlots = form.querySelectorAll('input[name="employer_meeting_time"]');
                        const timeSelected = Array.from(timeSlots).some(slot => slot.checked);
                        if (!timeSelected) {
                            timeInvalidFeedback.style.display = 'block';
                            isValid = false;
                        } else {
                            timeInvalidFeedback.style.display = 'none';
                        }
                    }

                    if (isValid) {
                        showStep(parseInt(nextStep));
                    }
                });
            });

            // Previous button click handler
            form.querySelectorAll('.prev-step').forEach(button => {
                button.addEventListener('click', () => {
                    const prevStep = button.getAttribute('data-prev');
                    showStep(parseInt(prevStep));
                });
            });

            // Form submission
            form.addEventListener('submit', function(event) {
                let isValid = true;

                // Validate all fields in the final step
                if (currentStep === 3) {
                    const inputs = form.querySelectorAll('#step-3 .form-control[required]');
                    inputs.forEach(input => {
                        if (!input.checkValidity()) {
                            isValid = false;
                        }
                    });
                } else {
                    isValid = false; // Prevent submission if not on the final step
                }

                if (!form.checkValidity() || !isValid) {
                    event.preventDefault();
                    event.stopPropagation();
                    form.classList.add('was-validated');
                } else {
                    event.preventDefault();
                    const formData = new FormData(form);
                    formData.append('employer_meeting_submit', '1');

                    fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                   
        
                        console.log(data);
                        
                        
                        if (data) {
                            const successDiv = document.createElement('div');
                            successDiv.className = 'fixed top-4 right-4 bg-green-500 text-white p-4 rounded-md shadow-lg fade-in';
                            successDiv.textContent = "Meeting scheduled successfully! You will receive a confirmation email soon.";
                            document.body.appendChild(successDiv);
                            setTimeout(() => successDiv.remove(), 3000);

                            form.reset();
                            form.classList.remove('was-validated');
                            showStep(1);
                            selectedDateInput.value = '';
                            nextStepBtn.disabled = true;
                            renderCalendar();
                        } else {
                            alert(data.message || "Something went wrong");
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('An error occurred. Please try again.');
                    });

                   
                }
            });

            // Hide time invalid feedback on selection
            const timeSlots = form.querySelectorAll('input[name="employer_meeting_time"]');
            timeSlots.forEach(slot => {
                slot.addEventListener('change', () => {
                    timeInvalidFeedback.style.display = 'none';
                });
            });
        });
    </script>
    </body>
</html>
    <?php
}
*/
function add_meeting_employer_form() {
    ?>
    <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* Custom styles for Calendly-like step-based design and date picker */
        .calendar-section {
            padding: 2rem 20px;
        }
        .calendar-container {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            font-family: var(--e-global-typography-583e54c-font-family), Sans-serif;
        }
        .calendar-header {
            background: linear-gradient(90deg, #E53123, #BC5F57);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .calendar-body {
            padding: 2rem;
            background: #f9fafb;
            min-height: 300px;
        }
        .step {
            display: none;
        }
        .step.active {
            display: block;
            animation: fadeIn 0.5s ease-in;
        }
        /* Custom Date Picker Styles */
        .custom-date-picker {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 0.5rem;
            text-align: center;
        }
        .calendar-day {
            padding: 0.5rem;
            border-radius: 50%;
            cursor: pointer;
            width: 100%;
            max-width: 40px;
            height: 40px;
            margin: auto;
            transition: all 0.2s ease;
        }
        .calendar-day:hover {
            background: #e5e7eb;
        }
        .calendar-day.selected {
            background: #E53123;
            color: white;
        }
        .calendar-day.disabled {
            color: #d1d5db;
            cursor: not-allowed;
        }
        .calendar-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        .calendar-nav button {
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            background-color: transparent !important;
            color: #E53123;
        }
        .time-slots-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 0.75rem;
        }
        .time-slot {
            position: relative;
        }
        .time-slot input[type="radio"] {
            display: none;
        }
        .time-slot label {
            display: block;
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #ffffff;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .time-slot label:hover {
            border-color: #E53123;
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        .time-slot input:checked + label {
            background: #E53123;
            color: white;
            border-color: #E53123;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.3);
        }
        .calendar-input, .form-control, .form-select {
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 0.5rem 0.75rem;
            width: 100%;
            font-size: 0.875rem;
        }
        .calendar-input:focus, .form-control:focus, .form-select:focus {
            border-color: #E53123;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            outline: none;
        }
        .invalid-feedback {
            display: none;
            font-size: 0.85rem;
            color: #dc2626;
            margin-top: 0.25rem;
        }
        .was-validated .form-control:invalid,
        .was-validated .calendar-input:invalid,
        .was-validated .form-select:invalid {
            border-color: #dc2626;
            background-image: none;
        }
        .was-validated .form-control:invalid ~ .invalid-feedback,
        .was-validated .calendar-input:invalid ~ .invalid-feedback,
        .was-validated .form-select:invalid ~ .invalid-feedback {
            display: block;
        }
        .was-validated .time-slots-section:invalid .invalid-feedback {
            display: block !important;
        }
        .alert-info {
            background: #bc5f572b;
            color: #E53123;
            border: 1px solid #BC5F57;
            padding: 1rem;
            border-radius: 16px;
            font-size: 0.9rem;
        }
        .form-control, .form-select {
            background-color: #fff !important;
            border-color: #d5d5d5 !important;
            height: 40px;
            font-size: 0.80em;
            padding: 4px 8px;
        }
        textarea.form-control{
            min-height: 100px !important;
        }
        .btn-primary {
            background: #E53123;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            transition: background 0.3s ease, transform 0.2s ease;
            color: white;
            cursor: pointer;
        }
        .btn-primary:hover {
            background: #E53123;
            transform: translateY(-2px);
        }
        .btn-primary:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
        }
        .btn-secondary {
            background: #6b7280;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            color: white;
            cursor: pointer;
            transition: background 0.3s ease, transform 0.2s ease;
        }
        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-2px);
        }
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            gap: 1rem;
            padding: 1rem;
            background: #f9fafb;
            border-bottom: 1px solid #e5e7eb;
        }
        .step-indicator div {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #d1d5db;
            transition: background 0.3s ease;
        }
        .step-indicator div.active {
            background: #E53123;
        }
        .form-text {
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 0.25rem;
        }
        .text-danger {
            color: #dc2626;
        }
        .mb-2 {
            margin-bottom: 0.5rem;
        }
        .mb-4 {
            margin-bottom: 1rem;
        }
        .flex {
            display: flex;
        }
        .justify-between {
            justify-content: space-between;
        }
        .justify-end {
            justify-content: flex-end;
        }
        .items-center {
            align-items: center;
        }
        .gap-2 {
            gap: 0.5rem;
        }
        .mt-6 {
            margin-top: 1.5rem;
        }
        .block {
            display: block;
        }
        .w-full {
            width: 100%;
        }
        /* File input validation styles */
        .file-validation-error {
            border-color: #dc2626 !important;
        }
        .select-validation-error {
            border-color: #dc2626 !important;
        }
        /* Success message styles */
        .fixed {
            position: fixed;
        }
        .top-4 {
            top: 1rem;
        }
        .right-4 {
            right: 1rem;
        }
        .bg-green-500 {
            background-color: #10b981;
        }
        .text-white {
            color: white;
        }
        .p-4 {
            padding: 1rem;
        }
        .rounded-md {
            border-radius: 6px;
        }
        .shadow-lg {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        }
    </style>
</head>
<body>
    <div class="calendar-section">
        <div id="calendarWrapper" class="calendar-container fade-in">
            <form id="scheduleForm" method="post" class="needs-validation" novalidate enctype="multipart/form-data">
                <input type="hidden" name="job_id" value="">
                <input type="hidden" name="employer_meeting_date" id="selectedDate" required>
                <div class="calendar-header">
                    <h4 class="text-xl font-semibold">Schedule a Meeting</h4>
                    <p class="text-sm">Select a date and time for your 30-minute discussion.</p>
                </div>
                <div class="step-indicator">
                    <div class="step-dot active" data-step="1"></div>
                    <div class="step-dot" data-step="2"></div>
                    <div class="step-dot" data-step="3"></div>
                </div>
                <div class="calendar-body">
                    <!-- Step 1: Date Selection -->
                    <div class="step active" id="step-1">
                        <h5 class="text-lg font-medium text-gray-800 mb-4">Select a Date</h5>
                        <div class="date-picker-section">
                            <label class="form-label text-sm font-medium text-gray-700">Preferred Date *</label>
                            <div class="custom-date-picker">
                                <div class="calendar-nav">
                                    <button type="button" id="prevMonth"><i class="bi bi-chevron-left"></i></button>
                                    <span id="currentMonthYear" class="font-medium"></span>
                                    <button type="button" id="nextMonth"><i class="bi bi-chevron-right"></i></button>
                                </div>
                                <div class="calendar-grid">
                                <div class="font-medium text-gray-600">Sun</div>
                                <div class="font-medium text-gray-600">Mon</div>
                                <div class="font-medium text-gray-600">Tue</div>
                                <div class="font-medium text-gray-600">Wed</div>
                                <div class="font-medium text-gray-600">Thu</div>
                                <div class="font-medium text-gray-600">Fri</div>
                                <div class="font-medium text-gray-600">Sat</div>
                            </div>
                            <div id="calendarDays" class="calendar-grid"></div>
                                <div class="invalid-feedback">Please select a valid future date</div>
                            </div>
                        </div>
                        <div class="flex justify-end mt-6">
                            <button type="button" class="btn btn-primary next-step" data-next="2" disabled>Next <i class="bi bi-arrow-right"></i></button>
                        </div>
                    </div>

                    <!-- Step 2: Time Slot Selection -->
                    <div class="step" id="step-2">
                        <h5 class="text-lg font-medium text-gray-800 mb-4">Select a Time</h5>
                        <div class="time-slots-section">
                            <label class="form-label text-sm font-medium text-gray-700">Preferred Time *</label>
                            <div class="time-slots-grid">
                                <div class="time-slot">
                                    <input type="radio" name="employer_meeting_time" value="09:00" id="slot-0900" required>
                                    <label for="slot-0900" class="text-gray-700">9:00 AM - 9:30 AM</label>
                                </div>
                                <div class="time-slot">
                                    <input type="radio" name="employer_meeting_time" value="09:45" id="slot-0945" required>
                                    <label for="slot-0945" class="text-gray-700">9:45 AM - 10:15 AM</label>
                                </div>
                                <div class="time-slot">
                                    <input type="radio" name="employer_meeting_time" value="10:30" id="slot-1030" required>
                                    <label for="slot-1030" class="text-gray-700">10:30 AM - 11:00 AM</label>
                                </div>
                                <div class="time-slot">
                                    <input type="radio" name="employer_meeting_time" value="11:15" id="slot-1115" required>
                                    <label for="slot-1115" class="text-gray-700">11:15 AM - 11:45 AM</label>
                                </div>
                                <div class="time-slot">
                                    <input type="radio" name="employer_meeting_time" value="14:00" id="slot-1400" required>
                                    <label for="slot-1400" class="text-gray-700">2:00 PM - 2:30 PM</label>
                                </div>
                                <div class="time-slot">
                                    <input type="radio" name="employer_meeting_time" value="14:45" id="slot-1445" required>
                                    <label for="slot-1445" class="text-gray-700">2:45 PM - 3:15 PM</label>
                                </div>
                                <div class="time-slot">
                                    <input type="radio" name="employer_meeting_time" value="15:30" id="slot-1530" required>
                                    <label for="slot-1530" class="text-gray-700">3:30 PM - 4:00 PM</label>
                                </div>
                                <div class="time-slot">
                                    <input type="radio" name="employer_meeting_time" value="16:15" id="slot-1615" required>
                                    <label for="slot-1615" class="text-gray-700">4:15 PM - 4:45 PM</label>
                                </div>
                            </div>
                            <div class="invalid-feedback">Please select a time slot</div>
                        </div>
                        <div class="flex justify-between mt-6">
                            <button type="button" class="btn btn-secondary prev-step" data-prev="1"><i class="bi bi-arrow-left"></i> Back</button>
                            <button type="button" class="btn btn-primary next-step" data-next="3">Next <i class="bi bi-arrow-right"></i></button>
                        </div>
                    </div>

                    <!-- Step 3: User Details -->
                    <div class="step" id="step-3">
                        <h5 class="text-lg font-medium text-gray-800 mb-4">Your Details</h5>
                        <div class="user-details-section">
                            <div class="mb-4">
                                <label class="form-label text-sm font-medium text-gray-700">Full Name *</label>
                                <input type="text" name="employer_meeting_name" class="form-control calendar-input block w-full" required minlength="2">
                                <div class="invalid-feedback">Please enter your full name (at least 2 characters)</div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label text-sm font-medium text-gray-700">Email *</label>
                                <input type="email" name="employer_meeting_email" class="form-control calendar-input block w-full" required>
                                <div class="invalid-feedback">Please enter a valid email address</div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label text-sm font-medium text-gray-700">Phone Number *</label>
                                <input type="tel" name="employer_meeting_phone" class="form-control calendar-input block w-full" required pattern="^\+?\d{10,15}$">
                                <div class="invalid-feedback">Enter a valid phone number (10-15 digits, optional + prefix)</div>
                            </div>

                            <div class="mb-4">
                                <label for="service_type" class="form-label text-sm font-medium text-gray-700">Select Service <span class="text-danger">*</span></label>
                                <select class="form-select block w-full" id="service_type" name="service_type" required>
                                    <option value="">-- Please choose an option --</option>
                                    <option value="schedule intake call">Schedule intake call</option>
                                    <option value="full cycle candidate placement">Full-cycle candidate placement</option>
                                    <option value="sourced candidate only">Sourced candidate only</option>
                                    <option value="question or general">Question or General</option>
                                </select>
                                <div class="invalid-feedback">Please select a service type.</div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-sm font-medium text-gray-700">Upload Documents <span class="text-danger">*</span></label>
                                <input type="file" class="form-control mb-2 block w-full" id="attachment1" name="attachment1" accept=".pdf,.doc,.docx" required>
                                <div class="invalid-feedback">Please upload the first document (PDF or Word).</div>

                                <input type="file" class="form-control mb-2 block w-full" id="attachment2" name="attachment2" accept=".pdf,.doc,.docx">
                                <input type="file" class="form-control mb-2 block w-full" id="attachment3" name="attachment3" accept=".pdf,.doc,.docx">

                                <div class="form-text">Allowed: PDF or Word (up to 3 files, first file is required).</div>
                            </div>

                            <div class="mb-4">
                                <label class="form-label text-sm font-medium text-gray-700">Message (Optional)</label>
                                <textarea name="employer_meeting_message" class="form-control calendar-input block w-full" rows="3" placeholder="Any specific topics you'd like to discuss?"></textarea>
                            </div>
                        </div>
                        <div class="flex justify-between mt-6">
                            <button type="button" class="btn btn-secondary prev-step" data-prev="2"><i class="bi bi-arrow-left"></i> Back</button>
                            <button type="submit" name="employer_meeting_submit" class="btn btn-primary flex items-center gap-2">
                                <i class="bi bi-calendar-plus"></i> Book Meeting
                            </button>
                        </div>
                    </div>
                </div>
                <div class="calendar-footer">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> 
                        <strong>Meeting Details:</strong> This will be a 30-minute discussion about the position. You'll receive a confirmation email with meeting details.
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('scheduleForm');
            const steps = form.querySelectorAll('.step');
            const stepDots = form.querySelectorAll('.step-dot');
            const timeInvalidFeedback = form.querySelector('.time-slots-section .invalid-feedback');
            const selectedDateInput = document.getElementById('selectedDate');
            let currentStep = 1;

            // Function to show a specific step
            function showStep(stepNumber) {
                steps.forEach(step => step.classList.remove('active'));
                stepDots.forEach(dot => dot.classList.remove('active'));
                form.querySelector(`#step-${stepNumber}`).classList.add('active');
                form.querySelector(`.step-dot[data-step="${stepNumber}"]`).classList.add('active');
                currentStep = stepNumber;
            }

            // Custom Date Picker Logic
            const calendarDays = document.getElementById('calendarDays');
            const currentMonthYear = document.getElementById('currentMonthYear');
            const prevMonthBtn = document.getElementById('prevMonth');
            const nextMonthBtn = document.getElementById('nextMonth');
            const nextStepBtn = form.querySelector('.next-step[data-next="2"]');
            let currentDate = new Date();
            let currentMonth = currentDate.getMonth();
            let currentYear = currentDate.getFullYear();

            function renderCalendar() {
                const firstDay = new Date(currentYear, currentMonth, 1).getDay();
                const lastDate = new Date(currentYear, currentMonth + 1, 0).getDate();
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const minDate = new Date(today);
                minDate.setDate(today.getDate() + 1); // Allow dates from tomorrow
                calendarDays.innerHTML = '';

                // Add empty divs for days before the first day of the month
                for (let i = 0; i < firstDay; i++) {
                    const emptyDay = document.createElement('div');
                    calendarDays.appendChild(emptyDay);
                }

                // Add days of the month
                for (let i = 1; i <= lastDate; i++) {
                    const day = document.createElement('div');
                    day.classList.add('calendar-day');
                    day.textContent = i;
                    const date = new Date(currentYear, currentMonth, i);
                    if (date < minDate) {
                        day.classList.add('disabled');
                    } else {
                        day.addEventListener('click', () => {
                            document.querySelectorAll('.calendar-day').forEach(d => d.classList.remove('selected'));
                            day.classList.add('selected');
                            selectedDateInput.value = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
                            nextStepBtn.disabled = false;
                            document.querySelector('.date-picker-section .invalid-feedback').style.display = 'none';
                        });
                    }
                    calendarDays.appendChild(day);
                }

                // Update month and year display
                currentMonthYear.textContent = `${new Date(currentYear, currentMonth).toLocaleString('default', { month: 'long' })} ${currentYear}`;
            }

            // Navigation for previous and next month
            prevMonthBtn.addEventListener('click', () => {
                currentMonth--;
                if (currentMonth < 0) {
                    currentMonth = 11;
                    currentYear--;
                }
                renderCalendar();
            });

            nextMonthBtn.addEventListener('click', () => {
                currentMonth++;
                if (currentMonth > 11) {
                    currentMonth = 0;
                    currentYear++;
                }
                renderCalendar();
            });

            // Initial calendar render
            renderCalendar();

            // File validation function
            function validateFile(fileInput) {
                if (!fileInput.files || fileInput.files.length === 0) {
                    return false;
                }
                const file = fileInput.files[0];
                const allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                const allowedExtensions = ['.pdf', '.doc', '.docx'];
                const fileName = file.name.toLowerCase();
                const hasValidExtension = allowedExtensions.some(ext => fileName.endsWith(ext));
                const hasValidType = allowedTypes.includes(file.type) || hasValidExtension;
                return hasValidType;
            }

            // Service type validation
            function validateServiceType() {
                const serviceType = document.getElementById('service_type');
                return serviceType.value !== '';
            }

            // Step validation functions
            function validateStep1() {
                return selectedDateInput.value !== '';
            }

            function validateStep2() {
                const timeSlots = form.querySelectorAll('input[name="employer_meeting_time"]');
                return Array.from(timeSlots).some(slot => slot.checked);
            }

            function validateStep3() {
                const requiredFields = form.querySelectorAll('#step-3 .form-control[required]:not([type="file"])');
                const serviceType = document.getElementById('service_type');
                const attachment1 = document.getElementById('attachment1');
                
                let isValid = true;
                
                // Validate text inputs
                requiredFields.forEach(input => {
                    if (!input.checkValidity()) {
                        isValid = false;
                    }
                });
                
                // Validate service type
                if (!validateServiceType()) {
                    serviceType.classList.add('select-validation-error');
                    serviceType.nextElementSibling.style.display = 'block';
                    isValid = false;
                } else {
                    serviceType.classList.remove('select-validation-error');
                    serviceType.nextElementSibling.style.display = 'none';
                }
                
                // Validate first file attachment
                if (!validateFile(attachment1)) {
                    attachment1.classList.add('file-validation-error');
                    attachment1.nextElementSibling.style.display = 'block';
                    isValid = false;
                } else {
                    attachment1.classList.remove('file-validation-error');
                    attachment1.nextElementSibling.style.display = 'none';
                }
                
                return isValid;
            }

            // Next button click handler
            form.querySelectorAll('.next-step').forEach(button => {
                button.addEventListener('click', () => {
                    const nextStep = button.getAttribute('data-next');
                    let isValid = true;

                    if (currentStep === 1) {
                        if (!validateStep1()) {
                            document.querySelector('.date-picker-section .invalid-feedback').style.display = 'block';
                            isValid = false;
                        } else {
                            document.querySelector('.date-picker-section .invalid-feedback').style.display = 'none';
                        }
                    } else if (currentStep === 2) {
                        if (!validateStep2()) {
                            timeInvalidFeedback.style.display = 'block';
                            isValid = false;
                        } else {
                            timeInvalidFeedback.style.display = 'none';
                        }
                    }

                    if (isValid) {
                        showStep(parseInt(nextStep));
                    }
                });
            });

            // Previous button click handler
            form.querySelectorAll('.prev-step').forEach(button => {
                button.addEventListener('click', () => {
                    const prevStep = button.getAttribute('data-prev');
                    showStep(parseInt(prevStep));
                });
            });

            // File input change handlers
            document.getElementById('attachment1').addEventListener('change', function() {
                const isValid = validateFile(this);
                if (!isValid && this.files.length > 0) {
                    this.classList.add('file-validation-error');
                    this.nextElementSibling.textContent = 'Invalid file type. Please upload PDF or Word document.';
                    this.nextElementSibling.style.display = 'block';
                } else {
                    this.classList.remove('file-validation-error');
                    this.nextElementSibling.style.display = 'none';
                }
            });

            // Service type change handler
            document.getElementById('service_type').addEventListener('change', function() {
                if (this.value !== '') {
                    this.classList.remove('select-validation-error');
                    this.nextElementSibling.style.display = 'none';
                }
            });

            // Form submission
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                
                let isValid = true;

                // Validate all steps
                if (!validateStep1()) {
                    isValid = false;
                }
                
                if (!validateStep2()) {
                    isValid = false;
                }
                
                if (!validateStep3()) {
                    isValid = false;
                }

                if (!isValid) {
                    form.classList.add('was-validated');
                    // If validation fails and we're on step 3, show the errors
                    if (currentStep === 3) {
                        // No need to change step, just show validation errors
                    }
                    return;
                }

                // If validation passes, submit the form
                const formData = new FormData(form);
                formData.append('employer_meeting_submit', '1');

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    console.log(data);
                    
                    if (data) {
                        const successDiv = document.createElement('div');
                        successDiv.className = 'fixed top-4 right-4 bg-green-500 text-white p-4 rounded-md shadow-lg fade-in';
                        successDiv.textContent = "Meeting scheduled successfully! You will receive a confirmation email soon.";
                        document.body.appendChild(successDiv);
                        setTimeout(() => successDiv.remove(), 3000);

                        form.reset();
                        form.classList.remove('was-validated');
                        showStep(1);
                        selectedDateInput.value = '';
                        nextStepBtn.disabled = true;
                        renderCalendar();
                    } else {
                        alert(data.message || "Something went wrong");
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
            });

            // Hide time invalid feedback on selection
            const timeSlots = form.querySelectorAll('input[name="employer_meeting_time"]');
            timeSlots.forEach(slot => {
                slot.addEventListener('change', () => {
                    timeInvalidFeedback.style.display = 'none';
                });
            });

            // Additional file validation for optional attachments
            document.getElementById('attachment2').addEventListener('change', function() {
                if (this.files.length > 0 && !validateFile(this)) {
                    this.classList.add('file-validation-error');
                    // Create or show error message
                    let errorMsg = this.nextElementSibling;
                    if (!errorMsg || !errorMsg.classList.contains('invalid-feedback')) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'invalid-feedback';
                        this.parentNode.insertBefore(errorMsg, this.nextSibling);
                    }
                    errorMsg.textContent = 'Invalid file type. Please upload PDF or Word document.';
                    errorMsg.style.display = 'block';
                } else {
                    this.classList.remove('file-validation-error');
                    const errorMsg = this.nextElementSibling;
                    if (errorMsg && errorMsg.classList.contains('invalid-feedback')) {
                        errorMsg.style.display = 'none';
                    }
                }
            });

            document.getElementById('attachment3').addEventListener('change', function() {
                if (this.files.length > 0 && !validateFile(this)) {
                    this.classList.add('file-validation-error');
                    // Create or show error message
                    let errorMsg = this.nextElementSibling;
                    if (!errorMsg || !errorMsg.classList.contains('invalid-feedback')) {
                        errorMsg = document.createElement('div');
                        errorMsg.className = 'invalid-feedback';
                        this.parentNode.insertBefore(errorMsg, this.nextSibling);
                    }
                    errorMsg.textContent = 'Invalid file type. Please upload PDF or Word document.';
                    errorMsg.style.display = 'block';
                } else {
                    this.classList.remove('file-validation-error');
                    const errorMsg = this.nextElementSibling;
                    if (errorMsg && errorMsg.classList.contains('invalid-feedback')) {
                        errorMsg.style.display = 'none';
                    }
                }
            });
        });
    </script>
    </body>
</html>
    <?php
}


function jm_insert_meeting_booking_employer($data) {
    global $wpdb;

    $table_name = $wpdb->prefix . 'employer_meeting_bookings';

     $service = sanitize_text_field($_POST['service_type']);

    if (empty($data) || !is_array($data)) {
        wp_send_json_error(['message' => 'Invalid data provided']);
    }

    $required_fields = [
        'employer_meeting_name',
        'employer_meeting_email',
        'employer_meeting_phone',
        'employer_meeting_date',
        'employer_meeting_time'
    ];
    foreach ($required_fields as $field) {
        if (empty($data[$field])) {
            wp_send_json_error([
                'message' => 'Missing required field: ' . str_replace('employer_meeting_', '', $field)
            ]);
        }
    }

    if (!filter_var($data['employer_meeting_email'], FILTER_VALIDATE_EMAIL)) {
        wp_send_json_error(['message' => 'Invalid email format']);
    }

    if (!preg_match("/^\+?\d{10,15}$/", $data['employer_meeting_phone'])) {
        wp_send_json_error(['message' => 'Invalid phone number format']);
    }

    if (strtotime($data['employer_meeting_date']) <= strtotime(date('Y-m-d'))) {
        wp_send_json_error(['message' => 'Please select a future date']);
    }



    // Handle file uploads
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    $uploaded_files = [];

    foreach (['attachment1','attachment2','attachment3'] as $key) {
        if (!empty($_FILES[$key]['name'])) {
            $upload = wp_handle_upload($_FILES[$key], ['test_form' => false]);
            if (!isset($upload['error'])) {
                $uploaded_files[$key] = $upload['url'];
            } else {
                $uploaded_files[$key] = '';
            }
        } else {
            $uploaded_files[$key] = '';
        }
    }

    // $inserted = $wpdb->insert(
    //     $table_name,
    //     [
    //         'job_id'                    => $data['job_id'] ?? 0,
    //         'employer_meeting_name'     => sanitize_text_field($data['employer_meeting_name']),
    //         'employer_meeting_email'    => sanitize_email($data['employer_meeting_email']),
    //         'employer_meeting_phone'    => sanitize_text_field($data['employer_meeting_phone']),
    //         'employer_meeting_date'     => sanitize_text_field($data['employer_meeting_date']),
    //         'employer_meeting_time'     => sanitize_text_field($data['employer_meeting_time']),
    //         'employer_meeting_message'  => sanitize_textarea_field($data['employer_meeting_message'] ?? ''),
    //         'service_type'              => $service,
    //         'file1'                     => $uploaded_files['attachment1'],
    //         'file2'                     => $uploaded_files['attachment2'],
    //         'file3'                     => $uploaded_files['attachment3'],
    //         'status'                    => 'scheduled',
    //     ],
    //     ['%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s']
    // );

    $inserted = $wpdb->insert(
    $table_name,
    [
        'job_id'                    => isset($data['job_id']) ? (int) $data['job_id'] : 0,
        'employer_meeting_name'     => sanitize_text_field($data['employer_meeting_name']),
        'employer_meeting_email'    => sanitize_email($data['employer_meeting_email']),
        'employer_meeting_phone'    => sanitize_text_field($data['employer_meeting_phone']),
        'employer_meeting_date'     => sanitize_text_field($data['employer_meeting_date']),
        'employer_meeting_time'     => sanitize_text_field($data['employer_meeting_time']),
        'employer_meeting_message'  => sanitize_textarea_field($data['employer_meeting_message'] ?? ''),
        'service_type'              => sanitize_text_field($service),
        'file1'                     => esc_url_raw($uploaded_files['attachment1']),
        'file2'                     => esc_url_raw($uploaded_files['attachment2']),
        'file3'                     => esc_url_raw($uploaded_files['attachment3']),
        'status'                    => 'scheduled',
    ],
    [
        '%d', // job_id
        '%s', // employer_meeting_name
        '%s', // employer_meeting_email
        '%s', // employer_meeting_phone
        '%s', // employer_meeting_date
        '%s', // employer_meeting_time
        '%s', // employer_meeting_message
        '%s', // service_type
        '%s', // file1
        '%s', // file2
        '%s', // file3
        '%s'  // status
    ]
);


    if ($inserted) {
        jm_send_meeting_emails($data,$uploaded_files);
    }

    if ($inserted) {
        wp_send_json_success(['message' => 'Meeting scheduled successfully!']);
        
    } else {
        wp_send_json_error(['message' => 'Failed to schedule meeting. Please try again.']);
    }
}


add_action('init', 'handle_employer_meeting_submission');

function handle_employer_meeting_submission() {
    if (isset($_POST['employer_meeting_submit'])) {
        jm_insert_meeting_booking_employer($_POST);
    }
}


/**
 * Send Meeting Emails to Admin and Employer
 */
function jm_send_meeting_emails($data,$files) {

    // $admin_email = get_option('admin_email');
     $admin_email = "test@yopmail.com";
    $site_name   = get_bloginfo('name');

    // Employer details
    $name    = sanitize_text_field($data['employer_meeting_name']);
    $email   = sanitize_email($data['employer_meeting_email']);
    $phone   = sanitize_text_field($data['employer_meeting_phone']);
    $date    = sanitize_text_field($data['employer_meeting_date']);
    $time    = sanitize_text_field($data['employer_meeting_time']);
    $message = !empty($data['employer_meeting_message']) ? sanitize_textarea_field($data['employer_meeting_message']) : 'N/A';

    /**
     * ADMIN EMAIL
     */
    $admin_subject = "New Employer Meeting Scheduled - {$site_name}";
    $admin_message = "
    <h2 style='color:#333;'>New Meeting Scheduled</h2>
    <p>A new meeting has been scheduled by an employer. Here are the details:</p>
    <table border='1' cellpadding='8' cellspacing='0' style='border-collapse: collapse; width: 100%;'>
        <tr><td><strong>Name</strong></td><td>{$name}</td></tr>
        <tr><td><strong>Email</strong></td><td>{$email}</td></tr>
        <tr><td><strong>Phone</strong></td><td>{$phone}</td></tr>
        <tr><td><strong>Date</strong></td><td>{$date}</td></tr>
        <tr><td><strong>Time</strong></td><td>{$time}</td></tr>
        <tr><td><strong>Message</strong></td><td>{$message}</td></tr>
         <tr>
            <td><strong>Files</strong></td>
            <td>" .
                (!empty($files['attachment1']) ? "<a href='{$files['attachment1']}' download>File 1</a><br>" : "") .
                (!empty($files['attachment2']) ? "<a href='{$files['attachment2']}' download>File 2</a><br>" : "") .
                (!empty($files['attachment3']) ? "<a href='{$files['attachment3']}' download>File 3</a>" : "") .
            "</td>
        </tr>
    </table>
    <p style='margin-top:20px;'>You can log in to the admin panel to manage this meeting.</p>
    ";

    wp_mail(
        $admin_email,
        $admin_subject,
        $admin_message,
        ['Content-Type: text/html; charset=UTF-8']
    );

    /**
     * EMPLOYER EMAIL
     */
    $user_subject = " Your Meeting Has Been Scheduled - {$site_name}";
    $user_message = "
    <h2 style='color:#333;'>Hello {$name},</h2>
    <p>Thank you for scheduling a meeting with us. Your meeting has been successfully scheduled.</p>
    <h4 style='margin-top:20px;'>Meeting Details:</h4>
    <ul>
        <li><strong>Date:</strong> {$date}</li>
        <li><strong>Time:</strong> {$time}</li>
    </ul>
    <p>We will contact you soon to confirm and provide further details.</p>
    <p style='margin-top:20px;'>Best Regards,<br><strong>{$site_name} Team</strong></p>
    ";

    wp_mail(
        $email,
        $user_subject,
        $user_message,
        ['Content-Type: text/html; charset=UTF-8']
    );
}




function candidate_dashboard_view() {
    global $wpdb;

    // Define table names
    $jobs_table = $wpdb->prefix . 'jobs';
    $applications_table = $wpdb->prefix . 'job_applications';
    $meetings_table = $wpdb->prefix . 'meeting_bookings';
    $contacts_table = $wpdb->prefix . 'contact_submissions';

    // Fetch total counts
    $total_jobs = $wpdb->get_var("SELECT COUNT(*) FROM $jobs_table");
    $total_applications = $wpdb->get_var("SELECT COUNT(*) FROM $applications_table");
    $total_meetings = $wpdb->get_var("SELECT COUNT(*) FROM $meetings_table");
    $total_contacts = $wpdb->get_var("SELECT COUNT(*) FROM $contacts_table");

    ?>
   <style>
    .candidate_backend .card-footer {
        background-color: #e531231c;
        border-top: 0;
    }
    .candidate_backend .card {
        border: 0;
        box-shadow: rgba(149, 157, 165, 0.2) 0px 8px 24px;
        border-radius: 10px;
        padding: 20px;
    }
    .candidate_backend .card-footer small {
        font-weight: 500;
        font-size: 15px;
    }
    .candidate_backend .card-icon-wrap img {
        width: 100%;
        max-width: 60px;
    }
    .candidate_backend .card-body {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 5px;
    }
   </style>
    <div class="container mt-4 candidate_backend">
        <h2 class="mb-4">Candidate Dashboard</h2>
        <div class="row g-4">
            <!-- Applications -->
            <div class="col-md-3">
                <div class="card h-100">
                    <div class="card-icon-wrap">
                        <img src="/wp-content/uploads/2025/09/icon-1.png" alt="icon">
                    </div>
                    <div class="card-body">
                        <h5 class="card-title">Applications</h5>
                        <p class="card-text fs-2 fw-bold"><?php echo $total_applications; ?></p>
                    </div>
                    <div class="card-footer">
                        <small>Total Job Applications</small>
                    </div>
                </div>
            </div>

            <!-- Meetings -->
            <div class="col-md-3">
                <div class="card h-100">
                      <div class="card-icon-wrap">
                        <img src="/wp-content/uploads/2025/09/icon-2.png" alt="icon">
                    </div>
                    <div class="card-body">
                        <h5 class="card-title">Meetings</h5>
                        <p class="card-text fs-2 fw-bold"><?php echo $total_meetings; ?></p>
                    </div>
                    <div class="card-footer">
                        <small>Scheduled Meetings</small>
                    </div>
                </div>
            </div>

            <!-- Contacts -->
            <div class="col-md-3">
                <div class="card h-100">
                      <div class="card-icon-wrap">
                        <img src="/wp-content/uploads/2025/09/icon-3.png" alt="icon">
                    </div>
                    <div class="card-body">
                        <h5 class="card-title">Contacts</h5>
                        <p class="card-text fs-2 fw-bold"><?php echo $total_contacts; ?></p>
                    </div>
                    <div class="card-footer">
                        <small>Contact Submissions</small>
                    </div>
                </div>
            </div>

            <!-- Jobs -->
            <div class="col-md-3">
                <div class="card h-100">
                      <div class="card-icon-wrap">
                        <img src="/wp-content/uploads/2025/09/icon-4.png" alt="icon">
                    </div>
                    <div class="card-body">
                        <h5 class="card-title">Jobs</h5>
                        <p class="card-text fs-2 fw-bold"><?php echo $total_jobs; ?></p>
                    </div>
                    <div class="card-footer">
                        <small>Active Job Listings</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}


// AJAX handler
add_action('wp_ajax_employer_contact_submit', 'employer_contact_submit');
add_action('wp_ajax_nopriv_employer_contact_submit', 'employer_contact_submit');

function employer_contact_submit() {
    global $wpdb;
    $table = $wpdb->prefix . "employer_contact_bookings";

    // Sanitize inputs
    $name   = sanitize_text_field($_POST['name']);
    $email  = sanitize_email($_POST['email']);
    $phone  = sanitize_text_field($_POST['phone']);
    $service = sanitize_text_field($_POST['service_type']);

    if (empty($name) || empty($email) || empty($phone) || empty($service)) {
        wp_send_json_error(['message' => 'All required fields must be filled']);
    }

    // Handle file uploads
    require_once(ABSPATH . 'wp-admin/includes/file.php');
    $uploaded_files = [];

    foreach (['attachment1','attachment2','attachment3'] as $key) {
        if (!empty($_FILES[$key]['name'])) {
            $upload = wp_handle_upload($_FILES[$key], ['test_form' => false]);
            if (!isset($upload['error'])) {
                $uploaded_files[$key] = $upload['url'];
            } else {
                $uploaded_files[$key] = '';
            }
        } else {
            $uploaded_files[$key] = '';
        }
    }

    // Save to DB
    $inserted = $wpdb->insert($table, [
        'employer_name'  => $name,
        'employer_email' => $email,
        'employer_phone' => $phone,
        'service_type'   => $service,
        'file1'          => $uploaded_files['attachment1'],
        'file2'          => $uploaded_files['attachment2'],
        'file3'          => $uploaded_files['attachment3']
    ]);

    if ($inserted) {
        employer_contact_send_emails([
            'name'    => $name,
            'email'   => $email,
            'phone'   => $phone,
            'service' => $service,
            'files'   => $uploaded_files,
        ]);

        wp_send_json_success(['message' => 'Form submitted successfully!']);
    }else{
         wp_send_json_error(['message' => 'Failed to submit form. Please try again.']);
    }

    
}

/**
 * Send email notifications to Admin and Employer
 */
function employer_contact_send_emails($data) {
    $admin_email = "test@yopmail.com";
    $site_name   = get_bloginfo('name');

    $name    = esc_html($data['name']);
    $email   = esc_html($data['email']);
    $phone   = esc_html($data['phone']);
    $service = esc_html($data['service']);
    $files   = $data['files'];

    /**
     * ADMIN EMAIL
     */
    $admin_subject = "New Employer Contact Submission - {$site_name}";
    $admin_message = "
    <h2 style='color:#333;'>New Employer Contact Submission</h2>
    <p>A new employer has submitted a contact form. Here are the details:</p>
    <table border='1' cellpadding='8' cellspacing='0' style='border-collapse: collapse; width: 100%;'>
        <tr><td><strong>Name</strong></td><td>{$name}</td></tr>
        <tr><td><strong>Email</strong></td><td>{$email}</td></tr>
        <tr><td><strong>Phone</strong></td><td>{$phone}</td></tr>
        <tr><td><strong>Service</strong></td><td>{$service}</td></tr>
        <tr>
            <td><strong>Files</strong></td>
            <td>" .
                (!empty($files['attachment1']) ? "<a href='{$files['attachment1']}' download>File 1</a><br>" : "") .
                (!empty($files['attachment2']) ? "<a href='{$files['attachment2']}' download>File 2</a><br>" : "") .
                (!empty($files['attachment3']) ? "<a href='{$files['attachment3']}' download>File 3</a>" : "") .
            "</td>
        </tr>
    </table>
    <p style='margin-top:20px;'>You can log in to the admin panel to review this submission.</p>
    ";

    wp_mail(
        $admin_email,
        $admin_subject,
        $admin_message,
        ['Content-Type: text/html; charset=UTF-8']
    );

    /**
     * EMPLOYER EMAIL
     */
    $user_subject = "Thank You for Contacting Us - {$site_name}";
    $user_message = "
    <h2 style='color:#333;'>Hello {$name},</h2>
    <p>Thank you for contacting <strong>{$site_name}</strong>. We have received your details and will get back to you soon.</p>
    <h4 style='margin-top:20px;'>Submission Summary:</h4>
    <ul>
        <li><strong>Service Selected:</strong> {$service}</li>
        <li><strong>Phone:</strong> {$phone}</li>
        <li><strong>Email:</strong> {$email}</li>
    </ul>
    <p style='margin-top:20px;'>Our team will review your request and reach out to you shortly.</p>
    <p>Best Regards,<br><strong>{$site_name} Team</strong></p>
    ";

    wp_mail(
        $email,
        $user_subject,
        $user_message,
        ['Content-Type: text/html; charset=UTF-8']
    );
}


add_shortcode("employer_contact_form_booking","employer_contact_form_booking");
function employer_contact_form_booking(){ 
    ob_start(); 
    ?>
    
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <form id="employerContactForm" class="p-4 border rounded shadow-sm bg-light needs-validation" novalidate enctype="multipart/form-data">
        
        <!-- Name -->
        <div class="mb-3">
            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="name" name="name" required placeholder="Enter your full name">
            <div class="invalid-feedback">Please enter your full name.</div>
        </div>

        <!-- Email -->
        <div class="mb-3">
            <label for="email" class="form-label">Email address <span class="text-danger">*</span></label>
            <input type="email" class="form-control" id="email" name="email" required placeholder="Enter your email">
            <div class="invalid-feedback">Please enter a valid email address.</div>
        </div>

        <!-- Phone -->
        <div class="mb-3">
            <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
            <input type="tel" pattern="^\+?\d{10,15}$" class="form-control" id="phone" name="phone" required placeholder="+1 123 456 7890">
            <div class="invalid-feedback">Please enter a valid phone number (+10 to 15 digits).</div>
        </div>

        <!-- Dropdown -->
        <div class="mb-3">
            <label for="service_type" class="form-label">Select Service <span class="text-danger">*</span></label>
            <select class="form-select" id="service_type" name="service_type" required>
                <option value="">-- Please choose an option --</option>
                <option value="schedule_intake_call">Schedule intake call</option>
                <option value="full_cycle_candidate_placement">Full-cycle candidate placement</option>
                <option value="sourced_candidate_only">Sourced candidate only</option>
                <option value="question_or_general">Question or General</option>
            </select>
            <div class="invalid-feedback">Please select a service type.</div>
        </div>

        <!-- File Uploads -->
        <div class="mb-3">
            <label class="form-label">Upload Documents <span class="text-danger">*</span></label>

            <input type="file" class="form-control mb-2" id="attachment1" name="attachment1" accept=".pdf,.doc,.docx" required>
            <div class="invalid-feedback">Please upload the first document (PDF or Word).</div>

            <input type="file" class="form-control mb-2" id="attachment2" name="attachment2" accept=".pdf,.doc,.docx">
            <input type="file" class="form-control mb-2" id="attachment3" name="attachment3" accept=".pdf,.doc,.docx">

            <div class="form-text">Allowed: PDF or Word (up to 3 files, first file is required).</div>
        </div>

        <!-- Submit -->
        <button type="submit" class="btn btn-primary w-100">Submit</button>
    </form>

    <!-- Bootstrap JS + Custom Validation + AJAX -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (() => {
        'use strict';
        const form = document.getElementById('employerContactForm');

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            let valid = true;

            // Name
            const name = document.getElementById('name');
            if (name.value.trim() === "") { valid = false; name.classList.add('is-invalid'); }
            else { name.classList.remove('is-invalid'); name.classList.add('is-valid'); }

            // Email
            const email = document.getElementById('email');
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailPattern.test(email.value.trim())) { valid = false; email.classList.add('is-invalid'); }
            else { email.classList.remove('is-invalid'); email.classList.add('is-valid'); }

            // Phone
            const phone = document.getElementById('phone');
            const phonePattern = /^\+?\d{10,15}$/;
            if (!phonePattern.test(phone.value.trim())) { valid = false; phone.classList.add('is-invalid'); }
            else { phone.classList.remove('is-invalid'); phone.classList.add('is-valid'); }

            // Dropdown
            const dropdown = document.getElementById('service_type');
            if (dropdown.value === "") { valid = false; dropdown.classList.add('is-invalid'); }
            else { dropdown.classList.remove('is-invalid'); dropdown.classList.add('is-valid'); }

            // File validation (attachment1 is required)
            const file1 = document.getElementById('attachment1');
            const file2 = document.getElementById('attachment2');
            const file3 = document.getElementById('attachment3');

            if (!file1.files.length) { valid = false; file1.classList.add('is-invalid'); }
            else { file1.classList.remove('is-invalid'); file1.classList.add('is-valid'); }

            // Optional files
            [file2, file3].forEach(f => {
                if (f.files.length > 0) {
                    f.classList.remove('is-invalid');
                    f.classList.add('is-valid');
                } else {
                    f.classList.remove('is-valid');
                }
            });

            // Submit if valid
            if (valid) {
                let formData = new FormData(form);
                formData.append('action', 'employer_contact_submit');

                fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert(data.data.message);
                        form.reset();
                        form.classList.remove('was-validated');
                    } else {
                        alert("Error: " + data.data.message);
                    }
                })
                .catch(err => {
                    alert("Something went wrong. Try again!");
                    console.error(err);
                });
            }

            form.classList.add('was-validated');
        });
    })();
    </script>

    <?php
    return ob_get_clean();
}



function employer_contact_form_booking_data(){
    global $wpdb;
    $table = $wpdb->prefix . "employer_contact_bookings";
    $results = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC");
    ?>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <div class="container my-5">
        <div class="p-2 shadow-lg border-0">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h3 class="mb-0"><i class="bi bi-inboxes-fill me-2"></i> Employer Submissions</h3>
            </div>
            <div class="card-body p-4">
                <?php if ($results): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-dark text-center">
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Service</th>
                                <th>Files</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($results as $row): ?>
                            <tr id="row-<?php echo $row->id; ?>">
                                <td class="text-center fw-bold"><?php echo $row->id; ?></td>
                                <td><?php echo esc_html($row->employer_name); ?></td>
                                <td><a href="mailto:<?php echo esc_attr($row->employer_email); ?>" class="text-decoration-none"><i class="bi bi-envelope me-1"></i><?php echo esc_html($row->employer_email); ?></a></td>
                                <td><a href="tel:<?php echo esc_attr($row->employer_phone); ?>" class="text-decoration-none"><i class="bi bi-telephone me-1"></i><?php echo esc_html($row->employer_phone); ?></a></td>
                                <td><?php echo esc_html($row->service_type); ?></td>
                                <td>
                                    <?php if ($row->file1): ?><a href="<?php echo esc_url($row->file1); ?>" download class="btn btn-outline-primary btn-sm mb-1"><i class="bi bi-download me-1"></i> File 1</a><br><?php endif; ?>
                                    <?php if ($row->file2): ?><a href="<?php echo esc_url($row->file2); ?>" download class="btn btn-outline-success btn-sm mb-1"><i class="bi bi-download me-1"></i> File 2</a><br><?php endif; ?>
                                    <?php if ($row->file3): ?><a href="<?php echo esc_url($row->file3); ?>" download class="btn btn-outline-warning btn-sm"><i class="bi bi-download me-1"></i> File 3</a><?php endif; ?>
                                </td>
                                <td class="text-muted small"><?php echo date("d M Y, h:i A", strtotime($row->created_at)); ?></td>
                                <td class="text-center">
                                    <button class="btn btn-info btn-sm view-btn me-1" data-id="<?php echo $row->id; ?>"><i class="bi bi-eye"></i> View</button>
                                    <button class="btn btn-danger btn-sm delete-btn" data-id="<?php echo $row->id; ?>"><i class="bi bi-trash"></i> Delete</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="alert alert-warning text-center mb-0"><i class="bi bi-exclamation-triangle me-2"></i>No submissions found.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100">
        <div id="liveToast" class="toast align-items-center text-white border-0" role="alert">
            <div class="d-flex">
                <div id="toastMessage" class="toast-body"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    </div>

    <!-- Modal for Viewing Details -->
    <div class="modal fade" id="viewModal" tabindex="-1">
      <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title"><i class="bi bi-file-earmark-text me-2"></i>Submission Details</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body" id="viewContent">
            <div class="text-center text-muted py-3">
              <div class="spinner-border text-primary mb-2"></div>
              <p>Loading...</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const toastEl = document.getElementById("liveToast");
        const toastBody = document.getElementById("toastMessage");
        const toast = new bootstrap.Toast(toastEl);

        function showToast(message, type="success") {
            toastEl.classList.remove("bg-success", "bg-danger", "bg-warning");
            if (type === "success") toastEl.classList.add("bg-success");
            if (type === "error") toastEl.classList.add("bg-danger");
            if (type === "warning") toastEl.classList.add("bg-warning");
            toastBody.innerHTML = message;
            toast.show();
        }

        // Delete Record
        document.querySelectorAll(".delete-btn").forEach(btn => {
            btn.addEventListener("click", function() {
                if (!confirm("Are you sure you want to delete this record?")) return;
                let id = this.dataset.id;
                fetch("<?php echo admin_url('admin-ajax.php'); ?>", {
                    method: "POST",
                    body: new URLSearchParams({
                        action: "employer_contact_delete",
                        id: id
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById("row-" + id).remove();
                        showToast("✅ Record deleted successfully!", "success");
                    } else {
                        showToast("❌ Error: " + data.data.message, "error");
                    }
                });
            });
        });

        // View Record
        document.querySelectorAll(".view-btn").forEach(btn => {
            btn.addEventListener("click", function() {
                let id = this.dataset.id;
                fetch("<?php echo admin_url('admin-ajax.php'); ?>", {
                    method: "POST",
                    body: new URLSearchParams({
                        action: "employer_contact_view",
                        id: id
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById("viewContent").innerHTML = data.data.html;
                        new bootstrap.Modal(document.getElementById("viewModal")).show();
                    } else {
                        showToast("❌ Error: " + data.data.message, "error");
                    }
                });
            });
        });
    });
    </script>

    <?php
}


// Delete
add_action('wp_ajax_employer_contact_delete', 'employer_contact_delete');
add_action('wp_ajax_nopriv_employer_contact_delete', 'employer_contact_delete');

function employer_contact_delete() {
    global $wpdb;
    $table = $wpdb->prefix . "employer_contact_bookings";
    $id = intval($_POST['id']);
    if ($wpdb->delete($table, ['id' => $id])) {
        wp_send_json_success();
    } else {
        wp_send_json_error(['message' => 'Could not delete record']);
    }
}

// View
add_action('wp_ajax_employer_contact_view', 'employer_contact_view');
add_action('wp_ajax_nopriv_employer_contact_view', 'employer_contact_view');

function employer_contact_view() {
    global $wpdb;
    $table = $wpdb->prefix . "employer_contact_bookings";
    $id = intval($_POST['id']);
    $row = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id));
    if ($row) {
        ob_start(); ?>
        <ul class="list-group">
            <li class="list-group-item"><strong>Name:</strong> <?php echo esc_html($row->employer_name); ?></li>
            <li class="list-group-item"><strong>Email:</strong> <?php echo esc_html($row->employer_email); ?></li>
            <li class="list-group-item"><strong>Phone:</strong> <?php echo esc_html($row->employer_phone); ?></li>
            <li class="list-group-item"><strong>Service:</strong> <?php echo esc_html($row->service_type); ?></li>
            <li class="list-group-item"><strong>Files:</strong><br>
                <?php if ($row->file1): ?><a href="<?php echo esc_url($row->file1); ?>" target="_blank">File 1</a><br><?php endif; ?>
                <?php if ($row->file2): ?><a href="<?php echo esc_url($row->file2); ?>" target="_blank">File 2</a><br><?php endif; ?>
                <?php if ($row->file3): ?><a href="<?php echo esc_url($row->file3); ?>" target="_blank">File 3</a><?php endif; ?>
            </li>
            <li class="list-group-item"><strong>Submitted On:</strong> <?php echo $row->created_at; ?></li>
        </ul>
        <?php
        wp_send_json_success(['html' => ob_get_clean()]);
    } else {
        wp_send_json_error(['message' => 'Record not found']);
    }
}


function jm_employer_menu(){
        add_menu_page('Employer Menu','Employers','manage_options','employers','EmployerPortal','dashicons-businessman',7);
        // add_submenu_page('employers', 'Employer Applications', 'Employer Applications', 'manage_options', 'employer-applications', 'employer_contact_form_booking_data');
        add_submenu_page('employers', 'Employer Meetings', 'Employer Meetings', 'manage_options', 'employer-meetings', 'employer_applications');
}
// =================== Admin Menu ===================
add_action('admin_menu', 'jm_admin_menu');
function jm_admin_menu() {
    add_menu_page('Jobs Manager', 'Candidates', 'manage_options', 'jobs-manager', 'candidate_dashboard_view', 'dashicons-businessman', 6);
    add_submenu_page('jobs-manager', 'Jobs', 'Jobs', 'manage_options', 'jobs-manager-crd', 'jm_jobs_list');
    add_submenu_page('jobs-manager', 'Add New Job', 'Add New Job', 'manage_options', 'jobs-manager-add', 'jm_add_job_form');
    add_submenu_page('jobs-manager', 'Job Applications', 'Applications', 'manage_options', 'jobs-manager-submissions', 'jm_jobs_submissions_list');
    add_submenu_page('jobs-manager', 'Meeting Bookings', 'Meetings', 'manage_options', 'jobs-manager-meetings', 'jm_meetings_list');
    add_submenu_page('jobs-manager', 'Contact Inquiries', 'Contacts', 'manage_options', 'jobs-manager-contacts', 'jm_contacts_list');
}

// =================== Job List (CRUD List Page) ===================
function jm_jobs_list() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'jobs';

    // Delete Action
    if (isset($_GET['action']) && $_GET['action'] == 'delete' && !empty($_GET['id'])) {
        $wpdb->delete($table_name, ['id' => intval($_GET['id'])]);
        echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Deleted!</strong> Job removed successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
              </div>';
    }

    $jobs = $wpdb->get_results("SELECT * FROM $table_name ORDER BY created_at DESC");
    ?>
    <style>
        .data_table_wrap th{
            background-color: #e53123c4;
            color: #fff;
            border-right: 1px solid #fff;
        }
        .data_table_wrap td{
            font-size: 15px;
            color: #3c3c3c !important;
        }
        .data_table_wrap a.btn.btn-sm.btn-outline-warning {
            background: #dcb104ff;
            color: #fff;
            font-weight: 500;
            margin-right: 10px;
            border: 0 !important;
        }
        .data_table_wrap span.badge.bg-secondary {
            background-color: #0080002b !important;
            padding: 10px;
            color: green;
        }
    </style>
 <?php
    echo '<div class="wrap bootstrap-wrapper container-fluid py-4">';
    echo '<div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Jobs Manager</h1>
            <a href="?page=jobs-manager-add" class="btn btn-success shadow-sm">
                <i class="bi bi-plus-circle me-1"></i> Add New Job
            </a>
          </div>';

    if ($jobs) {
        echo '<div class="table-responsive shadow-sm rounded">';
        echo '<table class="table table-hover align-middle mb-0 data_table_wrap">
                <thead class=" text-center">
                    <tr>
                        <th>ID</th>
                        <th>Company</th>
                        <th>Logo</th>
                        <th>Title</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>';

        foreach ($jobs as $job) {
            $status_class = ($job->status === 'active') ? 'success' : 'secondary';
            echo '<tr class="text-center">
                    <td><span class="fw-bold">' . $job->id . '</span></td>
                    <td>' . esc_html($job->company_name) . '</td>
                    <td>' . ($job->company_logo 
                                ? "<img src='" . esc_url($job->company_logo) . "' class='img-thumbnail rounded' style='width:50px;height:50px;object-fit:contain;' />" 
                                : '<span class="text-muted">No Logo</span>') . '</td>
                    <td class="text-start">' . esc_html($job->job_title) . '</td>
                    <td><i class="bi bi-geo-alt-fill text-primary"></i> ' . esc_html($job->job_location) . '</td>
                    <td><span class="badge bg-' . $status_class . '">' . esc_html(ucfirst($job->status)) . '</span></td>
                    <td>
                        <div class="btn-group" role="group">
                            <a href="?page=jobs-manager-add&action=edit&id=' . $job->id . '" 
                               class="btn btn-sm btn-outline-warning">
                               <i class="bi bi-pencil-square"></i> Edit
                            </a>
                            <a href="?page=jobs-manager-crd&action=delete&id=' . $job->id . '" 
                               onclick="return confirm(\'Are you sure you want to delete this job?\')" 
                               class="btn btn-sm btn-outline-danger">
                               <i class="bi bi-trash"></i> Delete
                            </a>
                        </div>
                    </td>
                  </tr>';
        }

        echo '</tbody></table></div>';
    } else {
        echo '<div class="alert alert-info text-center">
                <i class="bi bi-info-circle"></i> No jobs found. 
                <a href="?page=jobs-manager-add" class="alert-link">Add your first job</a>.
              </div>';
    }

    echo '</div>'; // wrap
}

// =================== Add/Edit Job Form ===================
function jm_add_job_form() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'jobs';

    $editing = false;
    $job = null;

    if (isset($_GET['action']) && $_GET['action'] == 'edit' && !empty($_GET['id'])) {
        $editing = true;
        $job = $wpdb->get_row("SELECT * FROM $table_name WHERE id=" . intval($_GET['id']));
    }

    if (isset($_POST['jm_submit'])) {
        // File Upload
        $logo_url = $editing ? $job->company_logo : '';
        if (!empty($_FILES['company_logo']['name'])) {
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            $uploaded = media_handle_upload('company_logo', 0);
            if (!is_wp_error($uploaded)) {
                $logo_url = wp_get_attachment_url($uploaded);
            }
        }

        $data = [
            'company_name' => sanitize_text_field($_POST['company_name']),
            'company_logo' => $logo_url,
            'job_title' => sanitize_text_field($_POST['job_title']),
            'job_location' => sanitize_text_field($_POST['job_location']),
            'job_type' => sanitize_text_field($_POST['job_type']),
            'department' => sanitize_text_field($_POST['department']),
            'salary_range' => sanitize_text_field($_POST['salary_range']),
            'job_description' => wp_kses_post($_POST['job_description']),
            'key_skills' => sanitize_text_field($_POST['key_skills']),
            'application_deadline' => sanitize_text_field($_POST['application_deadline']),
            'status' => sanitize_text_field($_POST['status']),
            'openings' => intval($_POST['openings'])
        ];

        if ($editing) {
            $wpdb->update($table_name, $data, ['id' => $job->id]);
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill"></i> Job Updated Successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
        } else {
            $wpdb->insert($table_name, $data);
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill"></i> Job Added Successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
        }
    }
    ?>
    <style>
        .add_job_wrap h3.mb-0 {
           background-color: #e530230a;
            padding: 22px;
            text-align: center;
            font-size: 28px;
            color: #e53123;
            font-weight: 700;
        }
        .add_job_wrap form label{
            font-size: 14px;
            color: #3b3b3b;
        }
        .add_job_wrap form input, .add_job_wrap form select, .add_job_wrap form textarea {
            border: 1px solid #d8d8d8 !important;
            padding: 6px !important;
            border-radius: 6px !important;
            max-width: 100% !important;
        }
        .add_job_btn {
            background-color: #e53123;
            color: #fff;
            font-weight: 600;
        }
    </style>

    <div class="wrap bootstrap-wrapper container py-4 add_job_wrap">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="p-0 shadow-lg border-2">
                    <div class="card-header">
                        <h3 class="mb-0"><i class="bi bi-briefcase-fill"></i> <?php echo $editing ? 'Edit Job' : 'Add New Job'; ?></h3>
                    </div>
                    <div class="card-body p-4">
                        <form method="post" enctype="multipart/form-data" id="jobForm" class="needs-validation" novalidate>
                            
                            <!-- Section: Company Info -->
                            <h5 class="mb-3 border-bottom pb-2">Company Information</h5>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Company Name *</label>
                                    <input type="text" name="company_name" value="<?php echo $editing ? esc_attr($job->company_name) : ''; ?>" class="form-control" required>
                                    <div class="invalid-feedback">Company Name is required</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Company Logo</label>
                                    <input type="file" name="company_logo" class="form-control">
                                    <?php if ($editing && $job->company_logo): ?>
                                        <img src="<?php echo esc_url($job->company_logo); ?>" width="80" class="mt-2 rounded shadow-sm border">
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Section: Job Details -->
                            <h5 class="mt-5 mb-3 border-bottom pb-2">Job Details</h5>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Job Title *</label>
                                    <input type="text" name="job_title" value="<?php echo $editing ? esc_attr($job->job_title) : ''; ?>" class="form-control" required>
                                    <div class="invalid-feedback">Job Title is required</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Job Location *</label>
                                    <input type="text" name="job_location" value="<?php echo $editing ? esc_attr($job->job_location) : ''; ?>" class="form-control" required>
                                    <div class="invalid-feedback">Job Location is required</div>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Job Type</label>
                                    <select name="job_type" class="form-select">
                                        <option value="Full-Time" <?php if ($editing && $job->job_type == 'Full-Time') echo 'selected'; ?>>Full-Time</option>
                                        <option value="Part-Time" <?php if ($editing && $job->job_type == 'Part-Time') echo 'selected'; ?>>Part-Time</option>
                                        <option value="Contract" <?php if ($editing && $job->job_type == 'Contract') echo 'selected'; ?>>Contract</option>
                                        <option value="Internship" <?php if ($editing && $job->job_type == 'Internship') echo 'selected'; ?>>Internship</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Department</label>
                                    <input type="text" name="department" value="<?php echo $editing ? esc_attr($job->department) : ''; ?>" class="form-control">
                                </div>
                            </div>

                            <div class="row g-4 mt-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Salary Range</label>
                                    <input type="text" name="salary_range" value="<?php echo $editing ? esc_attr($job->salary_range) : ''; ?>" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Application Deadline</label>
                                    <input type="date" name="application_deadline" value="<?php echo $editing ? esc_attr($job->application_deadline) : ''; ?>" class="form-control">
                                </div>
                            </div>

                            <!-- Section: Description -->
                            <h5 class="mt-5 mb-3 border-bottom pb-2">Job Description</h5>
                            <div class="mb-3">
                                <?php wp_editor($editing ? $job->job_description : '', 'job_description'); ?>
                            </div>

                            <!-- Section: Extra Info -->
                            <h5 class="mt-5 mb-3 border-bottom pb-2">Extra Information</h5>
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Key Skills</label>
                                    <input type="text" name="key_skills" value="<?php echo $editing ? esc_attr($job->key_skills) : ''; ?>" class="form-control" placeholder="e.g. PHP, JavaScript, MySQL">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Number of Openings</label>
                                    <input type="number" name="openings" value="<?php echo $editing ? esc_attr($job->openings) : '1'; ?>" class="form-control" min="1">
                                </div>
                            </div>

                            <div class="row g-4 mt-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold">Status</label>
                                    <select name="status" class="form-select">
                                        <option value="Active" <?php if ($editing && $job->status == 'Active') echo 'selected'; ?>>Active</option>
                                        <option value="Inactive" <?php if ($editing && $job->status == 'Inactive') echo 'selected'; ?>>Inactive</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Submit -->
                            <div class="mt-5 text-center">
                                <button type="submit" name="jm_submit" class="btn btn-lg add_job_btn shadow-sm px-5">
                                    <i class="bi bi-save"></i> <?php echo $editing ? 'Update Job' : 'Publish Job'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JS Validation -->
    <script>
        (function () {
            'use strict';
            const forms = document.querySelectorAll('.needs-validation');
            Array.from(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
    </script>
    <?php
}

// =================== Frontend Shortcode ===================
add_shortcode('job_portal', 'jm_job_portal_shortcode');

function jm_job_portal_shortcode($atts) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'jobs';
    $per_page = 6;
    $current_page = isset($_GET['jpage']) ? max(1, intval($_GET['jpage'])) : 1;
    $offset = ($current_page - 1) * $per_page;

    // Load Bootstrap & Icons
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">';
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';

    /**
     * =====================
     * Single Job Detail View with Enhanced Options
     * =====================
     */
    if (isset($_GET['job_id']) && intval($_GET['job_id'])) {
        $job_id = intval($_GET['job_id']);
        $job = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_name WHERE id = %d AND status='Active'", $job_id));
        if (!$job) return '<div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> Job not found.</div>';

        ob_start(); ?>
        <div class="container mt-4 detail_job_content">
            <div class="card shadow-lg border-0">
                <div class="card-body p-4">
                    <div class="row align-items-center mb-4">
                        <?php if ($job->company_logo): ?>
                        <div class="col-md-3 text-center">
                            <img src="<?php echo esc_url($job->company_logo); ?>" class="img-fluid mb-3 rounded shadow-sm" alt="<?php echo esc_attr($job->company_name); ?>">
                        </div>
                        <?php endif; ?>
                        <div class="right_sub_detail right-detail-content col-md-<?php echo $job->company_logo ? '9' : '12'; ?>">
                            <h2 class="fw-bold"><?php echo esc_html($job->job_title); ?></h2>
                            <p class="text-muted"><i class="bi bi-buildings me-1"></i> <?php echo esc_html($job->company_name); ?></p>
                            <p class="text-muted"><i class="bi bi-geo-alt me-1"></i> <?php echo esc_html($job->job_location); ?></p>
                             <p><strong><i class="bi bi-diagram-3 me-1"></i> Department:</strong> <?php echo esc_html($job->department); ?></p>
                            <p><strong><i class="bi bi-briefcase me-1"></i> Job Type:</strong> <?php echo esc_html($job->job_type); ?></p>
                            <p><strong><i class="bi bi-cash me-1"></i> Salary:</strong> <?php echo esc_html($job->salary_range); ?></p>
                        </div>
                    </div>

                    <div class="row mb-3 right-detail-content">
                        <div class="col-md-12">
                            <p><strong><i class="bi bi-lightbulb me-1"></i> Key Skills:</strong> <?php echo esc_html($job->key_skills); ?></p>
                            <p><strong><i class="bi bi-people me-1"></i> Openings:</strong> <?php echo esc_html($job->openings); ?></p>
                            <p><strong><i class="bi bi-calendar-event me-1"></i> Deadline:</strong> <?php echo esc_html($job->application_deadline); ?></p>
                        </div>
                    </div>

                    <hr>
                    <h4 class="fw-bold right-detail-content mt-4"><i class="bi bi-file-text"></i> Job Description</h4>
                    <div class="mb-4 job_sec_wrap">
                        <?php echo wp_kses_post(wpautop($job->job_description)); ?>
                    </div>

                    <!-- Action Buttons -->
                    <div class="row g-3">
                        <div class="col-md-2">
                            <button class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#applyModal">
                                <i class="bi bi-send-fill me-1"></i> Apply with Resume
                            </button>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#scheduleModal">
                                <i class="bi bi-calendar-check me-1"></i> Schedule Meeting
                            </button>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-outline-info w-100" data-bs-toggle="modal" data-bs-target="#contactModal">
                                <i class="bi bi-envelope me-1"></i> Quick Contact
                            </button>
                        </div>
                    </div>

                    <div class="mt-3 text-center">
                        <a href="<?php echo esc_url(remove_query_arg('job_id')); ?>" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Jobs
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Apply Modal -->
        <div class="modal fade job-detail-model" id="applyModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form id="applyForm" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <div class="modal-header text-white">
                            <h5 class="modal-title"><i class="bi bi-pencil-square"></i> Apply for <?php echo esc_html($job->job_title); ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal">
                                <!-- <svg width="25" height="25" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M0.367657 20.8458L20.8458 0.367657C21.3362 -0.122552 22.1361 -0.122552 22.6263 0.367657L24.2331 1.97436C24.7233 2.46457 24.7233 3.26448 24.2331 3.75488L3.75488 24.2331C3.26448 24.7233 2.46457 24.7233 1.97436 24.2331L0.367657 22.6263C-0.122552 22.1361 -0.122552 21.3362 0.367657 20.8458Z" fill="white"/>
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M20.8458 24.2331L0.367657 3.75488C-0.122552 3.26448 -0.122552 2.46457 0.367657 1.97436L1.97436 0.367657C2.46457 -0.122552 3.26448 -0.122552 3.75488 0.367657L24.2331 20.8458C24.7233 21.3362 24.7233 22.1361 24.2331 22.6263L22.6263 24.2331C22.1361 24.7233 21.3362 24.7233 20.8458 24.2331Z" fill="white"/>
                                </svg> -->
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="job_id" value="<?php echo intval($job->id); ?>">
                            <input type="hidden" name="action_type" value="apply">

                            <div class="mb-3">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="applicant_name" class="form-control" required>
                                <div class="invalid-feedback">Please enter your name</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Email *</label>
                                <input type="email" name="applicant_email" class="form-control" required>
                                <div class="invalid-feedback">Please enter a valid email</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Contact Number *</label>
                                <input type="text" name="applicant_contact" class="form-control" required pattern="\d{10,15}">
                                <div class="invalid-feedback">Enter a valid number (10-15 digits)</div>
                            </div>

                            <div class="mb-3 upload-file-wrap">
                                <label class="form-label">Upload Documents (PDF/DOC, up to 4 files) *</label>
                                <input type="file" name="file1" class="form-control mb-2 file-input" required>
                                <input type="file" name="file2" class="form-control mb-2 file-input">
                                <input type="file" name="file3" class="form-control mb-2 file-input">
                                <input type="file" name="file4" class="form-control mb-2 file-input">
                                <div class="invalid-feedback">Please upload at least one document</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" name="apply_submit" class="btn btn-success">
                                <i class="bi bi-send"></i> Submit Application
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Schedule Meeting Modal -->
        <div class="modal fade job-detail-model" id="scheduleModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form id="scheduleForm" method="post" class="needs-validation" novalidate>
                        <div class="modal-header  text-white">
                            <h5 class="modal-title"><i class="bi bi-calendar-check"></i> Schedule 30-Minute Meeting</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal">
                                 <!-- <svg width="25" height="25" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M0.367657 20.8458L20.8458 0.367657C21.3362 -0.122552 22.1361 -0.122552 22.6263 0.367657L24.2331 1.97436C24.7233 2.46457 24.7233 3.26448 24.2331 3.75488L3.75488 24.2331C3.26448 24.7233 2.46457 24.7233 1.97436 24.2331L0.367657 22.6263C-0.122552 22.1361 -0.122552 21.3362 0.367657 20.8458Z" fill="white"/>
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M20.8458 24.2331L0.367657 3.75488C-0.122552 3.26448 -0.122552 2.46457 0.367657 1.97436L1.97436 0.367657C2.46457 -0.122552 3.26448 -0.122552 3.75488 0.367657L24.2331 20.8458C24.7233 21.3362 24.7233 22.1361 24.2331 22.6263L22.6263 24.2331C22.1361 24.7233 21.3362 24.7233 20.8458 24.2331Z" fill="white"/>
                                </svg> -->
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="job_id" value="<?php echo intval($job->id); ?>">
                            <input type="hidden" name="action_type" value="schedule">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="meeting_name" class="form-control" required>
                                    <div class="invalid-feedback">Please enter your name</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="meeting_email" class="form-control" required>
                                    <div class="invalid-feedback">Please enter a valid email</div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone Number *</label>
                                    <input type="text" name="meeting_phone" class="form-control" required pattern="\d{10,15}">
                                    <div class="invalid-feedback">Enter a valid phone number</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Preferred Date *</label>
                                    <input type="date" name="meeting_date" class="form-control" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
                                    <div class="invalid-feedback">Please select a date</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Preferred Time *</label>
                                <select name="meeting_time" class="form-select" required>
                                    <option value="">Select Time Slot</option>
                                    <option value="09:00">9:00 AM - 9:30 AM</option>
                                    <option value="09:45">9:45 AM - 10:15 AM</option>
                                    <option value="10:30">10:30 AM - 11:00 AM</option>
                                    <option value="11:15">11:15 AM - 11:45 AM</option>
                                    <option value="14:00">2:00 PM - 2:30 PM</option>
                                    <option value="14:45">2:45 PM - 3:15 PM</option>
                                    <option value="15:30">3:30 PM - 4:00 PM</option>
                                    <option value="16:15">4:15 PM - 4:45 PM</option>
                                </select>
                                <div class="invalid-feedback">Please select a time slot</div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Message (Optional)</label>
                                <textarea name="meeting_message" class="form-control" rows="3" placeholder="Any specific topics you'd like to discuss?"></textarea>
                            </div>

                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> 
                                <strong>Meeting Details:</strong> This will be a 30-minute discussion about the position. 
                                You'll receive a confirmation email with meeting details.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" name="meeting_submit" class="btn btn-primary">
                                <i class="bi bi-calendar-plus"></i> Book Meeting
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Contact Form Modal -->
        <div class="modal fade job-detail-model" id="contactModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form id="contactForm" method="post" class="needs-validation" novalidate>
                        <div class="modal-header  text-white">
                            <h5 class="modal-title"><i class="bi bi-envelope"></i> Quick Contact</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal">
                                 <!-- <svg width="25" height="25" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M0.367657 20.8458L20.8458 0.367657C21.3362 -0.122552 22.1361 -0.122552 22.6263 0.367657L24.2331 1.97436C24.7233 2.46457 24.7233 3.26448 24.2331 3.75488L3.75488 24.2331C3.26448 24.7233 2.46457 24.7233 1.97436 24.2331L0.367657 22.6263C-0.122552 22.1361 -0.122552 21.3362 0.367657 20.8458Z" fill="white"/>
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M20.8458 24.2331L0.367657 3.75488C-0.122552 3.26448 -0.122552 2.46457 0.367657 1.97436L1.97436 0.367657C2.46457 -0.122552 3.26448 -0.122552 3.75488 0.367657L24.2331 20.8458C24.7233 21.3362 24.7233 22.1361 24.2331 22.6263L22.6263 24.2331C22.1361 24.7233 21.3362 24.7233 20.8458 24.2331Z" fill="white"/>
                                </svg> -->
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" name="job_id" value="<?php echo intval($job->id); ?>">
                            <input type="hidden" name="action_type" value="contact">

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="contact_name" class="form-control" required>
                                    <div class="invalid-feedback">Please enter your name</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email *</label>
                                    <input type="email" name="contact_email" class="form-control" required>
                                    <div class="invalid-feedback">Please enter a valid email</div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone Number *</label>
                                    <input type="text" name="contact_phone" class="form-control" required pattern="\d{10,15}">
                                    <div class="invalid-feedback">Enter a valid phone number</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Inquiry Type *</label>
                                    <select name="inquiry_type" class="form-select" required>
                                        <option value="">Select Option</option>
                                        <option value="Schedule phone screen">Schedule phone screen</option>
                                        <option value="Ask a question">Ask a question</option>
                                        <option value="General inquiry">General inquiry</option>
                                    </select>
                                    <div class="invalid-feedback">Please select an inquiry type</div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Message *</label>
                                <textarea name="contact_message" class="form-control" rows="4" placeholder="Your message here..." required></textarea>
                                <div class="invalid-feedback">Please enter your message</div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" name="contact_submit" class="btn btn-info">
                                <i class="bi bi-send"></i> Send Message
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Form Validation Scripts -->
        <script>
        (function () {
            'use strict';
            
            // Apply Form Validation
            const applyForm = document.getElementById('applyForm');
            applyForm.addEventListener('submit', function (event) {
                let isValid = applyForm.checkValidity();
                
                const fileInputs = applyForm.querySelectorAll('.file-input');
                let hasFile = false;
                fileInputs.forEach(input => {
                    if (input.files.length > 0) {
                        hasFile = true;
                    }
                });

                if (!hasFile) {
                    isValid = false;
                    fileInputs[0].setCustomValidity("Please upload at least one file");
                } else {
                    fileInputs[0].setCustomValidity("");
                }

                if (!isValid) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                applyForm.classList.add('was-validated');
            }, false);

            // Schedule Form Validation
            const scheduleForm = document.getElementById('scheduleForm');
            scheduleForm.addEventListener('submit', function (event) {
                if (!scheduleForm.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                scheduleForm.classList.add('was-validated');
            }, false);

            // Contact Form Validation
            const contactForm = document.getElementById('contactForm');
            contactForm.addEventListener('submit', function (event) {
                if (!contactForm.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                contactForm.classList.add('was-validated');
            }, false);
        })();
        </script>
        <?php
        return ob_get_clean();
    }

    // Filters
    $search_title = isset($_GET['search_title']) ? sanitize_text_field($_GET['search_title']) : '';
    $search_location = isset($_GET['search_location']) ? sanitize_text_field($_GET['search_location']) : '';
    $search_department = isset($_GET['search_department']) ? sanitize_text_field($_GET['search_department']) : '';

    $count_query = "SELECT COUNT(*) FROM $table_name WHERE status='Active'";
    $conditions = [];
    if ($search_title) $conditions[] = $wpdb->prepare("job_title LIKE %s", "%$search_title%");
    if ($search_location) $conditions[] = $wpdb->prepare("job_location LIKE %s", "%$search_location%");
    if ($search_department) $conditions[] = $wpdb->prepare("department LIKE %s", "%$search_department%");
    if ($conditions) $count_query .= ' AND ' . implode(' AND ', $conditions);

    $total_jobs = $wpdb->get_var($count_query);
    $total_pages = ceil($total_jobs / $per_page);

    $query = "SELECT * FROM $table_name WHERE status='Active'";
    if ($conditions) $query .= ' AND ' . implode(' AND ', $conditions);
    $query .= $wpdb->prepare(" ORDER BY created_at DESC LIMIT %d OFFSET %d", $per_page, $offset);
    $jobs = $wpdb->get_results($query);

    ob_start(); ?>

        <style>
        /* #jobs_container .card-title{
		    color: #e53123 !important;
	}
        #jobs_container a.btn.btn-outline-primary {
            background-color: #e53123;
            border: 0;
            padding: 10px 20px;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
    } */
    </style>
    <div class="container mt-4">
        <!-- Search Filters -->
        <div class="card search__card p-3 mb-4">
            <div class="row g-3">
                <div class="col-md-4">
                    <input type="text" id="search_title" placeholder="Search by Job Title" class="form-control" value="<?php echo esc_attr($search_title); ?>">
                </div>
                <div class="col-md-4">
                    <input type="text" id="search_location" placeholder="Search by Location" class="form-control" value="<?php echo esc_attr($search_location); ?>">
                </div>
                <div class="col-md-4">
                    <input type="text" id="search_department" placeholder="Search by Department" class="form-control" value="<?php echo esc_attr($search_department); ?>">
                </div>
            </div>
        </div>

        <!-- Jobs Grid -->
        <div class="row" id="jobs_container">
            <?php if ($jobs): ?>
                <?php foreach ($jobs as $job): ?>
                    <div class="col-md-6 col-lg-4 mb-4 job-card" 
                         data-title="<?php echo strtolower(esc_attr($job->job_title)); ?>" 
                         data-location="<?php echo strtolower(esc_attr($job->job_location)); ?>" 
                         data-department="<?php echo strtolower(esc_attr($job->department)); ?>">

                        <div class="card h-100 shadow-sm hover-shadow">
                            <?php if ($job->company_logo): ?>
                                <img src="<?php echo esc_url($job->company_logo); ?>" class="card-img-top" alt="<?php echo esc_attr($job->company_name); ?>">
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title fw-bold text-primary"><?php echo esc_html($job->job_title); ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted"><i class="bi bi-buildings me-1"></i> <?php echo esc_html($job->company_name); ?></h6>
                                <p class="card-text"><i class="bi bi-geo-alt me-1"></i> <?php echo esc_html($job->job_location); ?></p>
                                <p class="btm_text small text-muted mb-2"><i class="bi bi-diagram-3 me-1"></i> <?php echo esc_html($job->department); ?> | <i class="bi bi-briefcase me-1"></i> <?php echo esc_html($job->job_type); ?></p>
                                <a href="<?php echo esc_url(add_query_arg('job_id', $job->id)); ?>" class="btn btn-outline-primary btn-sm">
                                    <!-- <i class="bi bi-eye"></i>  -->
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="alert alert-info"><i class="bi bi-info-circle"></i> No jobs found.</div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <nav aria-label="Jobs Pagination">
                <ul class="pagination justify-content-center mt-4">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php echo $i == $current_page ? 'active' : ''; ?>">
                            <a class="page-link" href="<?php echo esc_url(add_query_arg('jpage', $i)); ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <style>
        .hover-shadow:hover { transform: translateY(-3px); transition: 0.2s; }
    </style>

    <script>
    (function(){
        const titleInput = document.getElementById('search_title');
        const locationInput = document.getElementById('search_location');
        const deptInput = document.getElementById('search_department');
        const jobCards = document.querySelectorAll('.job-card');

        function filterJobs() {
            const title = titleInput.value.toLowerCase();
            const location = locationInput.value.toLowerCase();
            const dept = deptInput.value.toLowerCase();

            jobCards.forEach(card => {
                const cardTitle = card.getAttribute('data-title');
                const cardLocation = card.getAttribute('data-location');
                const cardDept = card.getAttribute('data-department');

                if(cardTitle.includes(title) && cardLocation.includes(location) && cardDept.includes(dept)) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }

        titleInput.addEventListener('input', filterJobs);
        locationInput.addEventListener('input', filterJobs);
        deptInput.addEventListener('input', filterJobs);
    })();
    </script>
    <?php
    return ob_get_clean();
}



function send_job_submission_email($data) {
    // Admin email
    $admin_email = 'test@yopmail.com';

    $job_title = $data['Job Title'] ?? '';
    $user_name = $data['name'] ?? '';
    $user_email = $data['email'] ?? '';
    $user_phone = $data['contact'] ?? '';

    // File List
    $file_list_html = '';
    if (!empty($data['files']) && is_array($data['files'])) {
        $file_list_html .= '<ul style="padding-left: 0; list-style: none; margin: 0;">';
        foreach ($data['files'] as $file) {
            if (!empty($file)) {
                $file_list_html .= '<li style="padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                    <a href="' . esc_url($file) . '" target="_blank" style="text-decoration: none; color: #2980b9; font-weight: 500;">
                        📄 ' . basename($file) . '
                    </a>
                </li>';
            }
        }
        $file_list_html .= '</ul>';
    } else {
        $file_list_html = '<p style="color: #7f8c8d; font-style: italic;">No files uploaded.</p>';
    }

    // Function to generate HTML with inline CSS
    $generate_email_html = function($title, $intro, $file_section_text) use ($user_name, $user_email, $user_phone, $job_title, $file_list_html) {
        return '
        <html>
        <body style="margin:0; padding:0; background-color:#f4f4f4; font-family:Arial, sans-serif;">
            <div style="max-width:600px; margin:40px auto; background-color:#ffffff; border-radius:10px; overflow:hidden; border:1px solid #e0e0e0;">
                <div style="background-color:#2c3e50; color:#ffffff; padding:25px; text-align:center;">
                    <h2 style="margin:0; font-size:22px;">' . esc_html($title) . '</h2>
                </div>
                <div style="padding:25px;">
                    <p style="font-size:16px; color:#333333;">' . $intro . '</p>

                    <table style="width:100%; border-collapse:collapse; font-size:15px; margin-top:20px;">
                        <tr>
                            <th style="text-align:left; padding:10px; background-color:#ecf0f1; width:30%;">Name</th>
                            <td style="padding:10px;">' . esc_html($user_name) . '</td>
                        </tr>
                        <tr>
                            <th style="text-align:left; padding:10px; background-color:#ecf0f1;">Email</th>
                            <td style="padding:10px;">' . esc_html($user_email) . '</td>
                        </tr>
                        <tr>
                            <th style="text-align:left; padding:10px; background-color:#ecf0f1;">Phone</th>
                            <td style="padding:10px;">' . esc_html($user_phone) . '</td>
                        </tr>
                        <tr>
                            <th style="text-align:left; padding:10px; background-color:#ecf0f1;">Job Title</th>
                            <td style="padding:10px;">' . esc_html($job_title) . '</td>
                        </tr>
                    </table>

                    <div style="margin-top:30px;">
                        <h3 style="font-size:16px; color:#2c3e50; margin-bottom:10px;">' . $file_section_text . '</h3>
                        ' . $file_list_html . '
                    </div>
                </div>
                <div style="background-color:#ecf0f1; padding:15px; text-align:center; font-size:12px; color:#777;">
                    This is an automated message from your website.
                </div>
            </div>
        </body>
        </html>';
    };

    // Admin Email Content
    $admin_subject = 'New Job Application: ' . $job_title;
    $admin_intro = 'A candidate has submitted an application for the position below.';
    $admin_message = $generate_email_html('New Job Application', $admin_intro, 'Uploaded Documents');

    // User Email Content
    $user_subject = 'Application Received for: ' . $job_title;
    $user_intro = 'Hi ' . esc_html($user_name) . ',<br><br>Your job application has been submitted successfully. Here are the details we received:';
    $user_message = $generate_email_html('Application Confirmation', $user_intro, 'Your Uploaded Documents');

    // Headers
    $headers = ['Content-Type: text/html; charset=UTF-8'];

    // Send both emails
    $sent_admin = wp_mail($admin_email, $admin_subject, $admin_message, $headers);
    $sent_user  = wp_mail($user_email, $user_subject, $user_message, $headers);

    return ($sent_admin && $sent_user) ? true : false;
}



function send_meeting_emails($data) {
    if (empty($data) || !is_array($data)) return false;

    // Admin email
    $admin_email = 'test@yopmail.com'; // Change to your admin email

    // Prepare data
    $job_title     = $data['Job Title'] ?? '';
    $user_name     = $data['name'] ?? '';
    $user_email    = $data['email'] ?? '';
    $user_phone    = $data['phone'] ?? '';
    $meeting_date  = $data['meeting_date'] ?? '';
    $meeting_time  = $data['meeting_time'] ?? '';
    $user_message  = $data['message'] ?? '';
    $status        = $data['status'] ?? '';

    // ------------------- Admin Email -------------------
    $admin_content = '
    <html>
    <body style="font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif; background-color: #f0f2f5; margin: 0; padding: 0;">
        <div style="max-width: 700px; margin: 40px auto; background: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
            <div style="background-color: #d9534f; color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center;">
                <h2 style="margin: 0; font-size: 24px;">New Meeting Scheduled</h2>
            </div>
            <div style="padding: 20px 0;">
                <p style="font-size: 16px; color: #333; margin-bottom: 20px;">A new meeting has been scheduled by a user. Here are the details:</p>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Job Title</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($job_title).'</td></tr>
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Name</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($user_name).'</td></tr>
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Email</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($user_email).'</td></tr>
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Phone</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($user_phone).'</td></tr>
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Date</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($meeting_date).'</td></tr>
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Time</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($meeting_time).'</td></tr>
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Message</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($user_message).'</td></tr>
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Status</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($status).'</td></tr>
                </table>
            </div>
            <div style="margin-top: 30px; text-align: center; font-size: 12px; color: #888;">
                
            </div>
        </div>
    </body>
    </html>';

    // ------------------- User Email -------------------
    $user_content = '
    <html>
    <body style="font-family: Segoe UI, Tahoma, Geneva, Verdana, sans-serif; background-color: #f0f2f5; margin: 0; padding: 0;">
        <div style="max-width: 700px; margin: 40px auto; background: #ffffff; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
            <div style="background-color: #28a745; color: white; padding: 20px; border-radius: 8px 8px 0 0; text-align: center;">
                <h2 style="margin: 0; font-size: 24px;">Meeting Scheduled Successfully</h2>
            </div>
            <div style="padding: 20px 0;">
                <p style="font-size: 16px; color: #333; margin-bottom: 20px;">Hi '.esc_html($user_name).',</p>
                <p style="font-size: 16px; color: #333; margin-bottom: 20px;">Thank you for scheduling a meeting with us. Here are your meeting details:</p>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Job Title</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($job_title).'</td></tr>
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Date</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($meeting_date).'</td></tr>
                    <tr><th style="text-align: left; padding: 12px; background-color: #f9f9f9; color: #555;">Time</th><td style="padding: 12px; border-bottom: 1px solid #e0e0e0;">'.esc_html($meeting_time).'</td></tr>
                </table>
                <p style="font-size: 16px; color: #333; margin-top: 20px;">We look forward to speaking with you!</p>
            </div>
            <div style="margin-top: 30px; text-align: center; font-size: 12px; color: #888;">
                This is an automated confirmation from your WordPress site.
            </div>
        </div>
    </body>
    </html>';

    // Headers
    $headers = ['Content-Type: text/html; charset=UTF-8'];

    // Send emails
    $sent_admin = wp_mail($admin_email, 'New Meeting Scheduled: '.$job_title, $admin_content, $headers);
    $sent_user  = wp_mail($user_email, 'Your Meeting is Scheduled: '.$job_title, $user_content, $headers);

    return ($sent_admin && $sent_user) ? true : false;
}


function send_inquiry_emails($data) {
    if (empty($data) || !is_array($data)) return false;

    // Admin email
    $admin_email = 'test@yopmail.com'; // Change to your admin email

    // Extract data
    $job_title     = $data['Job Title'] ?? '';
    $user_name     = $data['name'] ?? '';
    $user_email    = $data['email'] ?? '';
    $user_phone    = $data['phone'] ?? '';
    $inquiry_type  = $data['inquiry_type'] ?? '';
    $user_message  = $data['message'] ?? '';

    // Common HTML content template with inline CSS only
    $html_template = function($title, $body_content) {
        return '
        <html>
        <body style="margin:0; padding:0; background-color:#f4f4f4; font-family:Arial, sans-serif;">
            <div style="max-width:600px; margin:40px auto; background-color:#ffffff; border-radius:10px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.1);">
                <div style="background-color:#004085; color:#ffffff; padding:20px; text-align:center;">
                    <h2 style="margin:0; font-size:22px;">'.esc_html($title).'</h2>
                </div>
                <div style="padding:30px 20px;">
                    '.$body_content.'
                </div>
                <div style="background-color:#f0f0f0; padding:15px; text-align:center; font-size:12px; color:#777;">
                    This is an automated message from a website. Please do not reply.
                </div>
            </div>
        </body>
        </html>';
    };

    // 1️⃣ Admin Email Content
    $admin_body = '
        <p style="font-size:16px; color:#333333; margin-bottom:20px;">A new inquiry has been submitted with the following details:</p>
        <table style="width:100%; border-collapse:collapse; font-size:15px; color:#333;">
            <tr>
                <th style="text-align:left; background-color:#f8f9fa; padding:10px; border:1px solid #ddd;">Job Title</th>
                <td style="padding:10px; border:1px solid #ddd;">'.esc_html($job_title).'</td>
            </tr>
            <tr>
                <th style="text-align:left; background-color:#f8f9fa; padding:10px; border:1px solid #ddd;">Name</th>
                <td style="padding:10px; border:1px solid #ddd;">'.esc_html($user_name).'</td>
            </tr>
            <tr>
                <th style="text-align:left; background-color:#f8f9fa; padding:10px; border:1px solid #ddd;">Email</th>
                <td style="padding:10px; border:1px solid #ddd;">'.esc_html($user_email).'</td>
            </tr>
            <tr>
                <th style="text-align:left; background-color:#f8f9fa; padding:10px; border:1px solid #ddd;">Phone</th>
                <td style="padding:10px; border:1px solid #ddd;">'.esc_html($user_phone).'</td>
            </tr>
            <tr>
                <th style="text-align:left; background-color:#f8f9fa; padding:10px; border:1px solid #ddd;">Inquiry Type</th>
                <td style="padding:10px; border:1px solid #ddd;">'.esc_html($inquiry_type).'</td>
            </tr>
            <tr>
                <th style="text-align:left; background-color:#f8f9fa; padding:10px; border:1px solid #ddd;">Message</th>
                <td style="padding:10px; border:1px solid #ddd;">'.nl2br(esc_html($user_message)).'</td>
            </tr>
        </table>';

    $html_admin = $html_template("New Inquiry Received", $admin_body);

    // 2️⃣ User Email Content
    $user_body = '
        <p style="font-size:16px; color:#333333;">Hi <strong>'.esc_html($user_name).'</strong>,</p>
        <p style="font-size:16px; color:#333333; margin-bottom:20px;">Thank you for your inquiry. Here are the details you submitted:</p>
        <table style="width:100%; border-collapse:collapse; font-size:15px; color:#333;">
            <tr>
                <th style="text-align:left; background-color:#f8f9fa; padding:10px; border:1px solid #ddd;">Job Title</th>
                <td style="padding:10px; border:1px solid #ddd;">'.esc_html($job_title).'</td>
            </tr>
            <tr>
                <th style="text-align:left; background-color:#f8f9fa; padding:10px; border:1px solid #ddd;">Inquiry Type</th>
                <td style="padding:10px; border:1px solid #ddd;">'.esc_html($inquiry_type).'</td>
            </tr>
            <tr>
                <th style="text-align:left; background-color:#f8f9fa; padding:10px; border:1px solid #ddd;">Message</th>
                <td style="padding:10px; border:1px solid #ddd;">'.nl2br(esc_html($user_message)).'</td>
            </tr>
        </table>
        <p style="font-size:16px; color:#333333; margin-top:20px;">We will get back to you shortly!</p>';

    $html_user = $html_template("Your Inquiry is Received", $user_body);

    // Headers
    $headers = ['Content-Type: text/html; charset=UTF-8'];

    // Send emails
    $sent_admin = wp_mail($admin_email, "New Inquiry: $job_title", $html_admin, $headers);
    $sent_user  = wp_mail($user_email, "Your Inquiry is Received: $job_title", $html_user, $headers);

    return ($sent_admin && $sent_user) ? true : false;
}


// Usage





// Usage



// =================== Handle Form Submissions ===================
add_action('init', function() {
    global $wpdb;
    
    // Handle Job Application Submission
    if (isset($_POST['apply_submit']) && isset($_POST['action_type']) && $_POST['action_type'] === 'apply') {
        $table_name = $wpdb->prefix . 'job_applications';
        $job_id = intval($_POST['job_id']);
        $name = sanitize_text_field($_POST['applicant_name']);
        $email = sanitize_email($_POST['applicant_email']);
        $contact = sanitize_text_field($_POST['applicant_contact']);

        $files = [];
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        for ($i=1;$i<=4;$i++) {
            if (!empty($_FILES['file'.$i]['name'])) {
                $upload = media_handle_upload('file'.$i, 0);
                $files['file'.$i] = is_wp_error($upload) ? '' : wp_get_attachment_url($upload);
            } else {
                $files['file'.$i] = '';
            }
        }


        $wpdb->insert($table_name, array_merge([
            'job_id' => $job_id,
            'name' => $name,
            'email' => $email,
            'contact' => $contact,
        ], $files));

         $job = $wpdb->get_row($wpdb->prepare("SELECT job_title FROM {$wpdb->prefix}jobs WHERE id=%d", $job_id));

        $data = [
            "name"      => $name,
            "email"     => $email,
            "contact"   => $contact,
            "files"     => $files,
            "Job Title" => $job ? $job->job_title : ''
        ];

        send_job_submission_email($data);

       


       echo '
        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

        <!-- Toast HTML -->
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
        <div id="liveToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
            <div class="toast-body">
                Application submitted successfully!
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
        </div>

        <!-- Bootstrap JS Bundle (includes Popper) -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

        <!-- Toast JS -->
        <script>
        var toastEl = document.getElementById("liveToast");
        var toast = new bootstrap.Toast(toastEl);
        toast.show();

        // Redirect after 3 seconds
        setTimeout(() => {
            window.location = "'.get_permalink().'";
        }, 3000);
        </script>
        ';


        
        exit;
    }


   
    
    // Handle Meeting Booking Submission
    if (isset($_POST['meeting_submit']) && isset($_POST['action_type']) && $_POST['action_type'] === 'schedule') {
        $table_name = $wpdb->prefix . 'meeting_bookings';
        
        $job_id = intval($_POST['job_id']);
        $name = sanitize_text_field($_POST['meeting_name']);
        $email = sanitize_email($_POST['meeting_email']);
        $phone = sanitize_text_field($_POST['meeting_phone']);
        $date = sanitize_text_field($_POST['meeting_date']);
        $time = sanitize_text_field($_POST['meeting_time']);
        $message = sanitize_textarea_field($_POST['meeting_message']);

        // Check if time slot is already booked
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE meeting_date = %s AND meeting_time = %s AND status = 'scheduled'",
            $date, $time
        ));

        if ($existing > 0) {
            echo '<script>alert("This time slot is already booked. Please select another time.");window.history.back();</script>';
            exit;
        }

        $wpdb->insert($table_name, [
            'job_id' => $job_id,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'meeting_date' => $date,
            'meeting_time' => $time,
            'message' => $message,
            'status' => 'scheduled'
        ]);

         $job = $wpdb->get_row($wpdb->prepare("SELECT job_title FROM {$wpdb->prefix}jobs WHERE id=%d", $job_id));

       $data=[
            "Job Title" => $job ? $job->job_title : '',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'meeting_date' => $date,
            'meeting_time' => $time,
            'message' => $message,
            'status' => 'scheduled'
       ];

       send_meeting_emails($data);

       echo '<!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

        <!-- Toast HTML -->
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
        <div id="liveToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
            <div class="toast-body">
                Meeting scheduled successfully! You will receive a confirmation email shortly.
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
        </div>

        <!-- Bootstrap JS Bundle (includes Popper) -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

        <!-- Toast JS -->
        <script>
        var toastEl = document.getElementById("liveToast");
        var toast = new bootstrap.Toast(toastEl);
        toast.show();

        // Redirect after 3 seconds
        setTimeout(() => {
            window.location = "'.get_permalink().'";
        }, 3000);
        </script>';

        
        exit;
    }
    
    // Handle Contact Form Submission
    if (isset($_POST['contact_submit']) && isset($_POST['action_type']) && $_POST['action_type'] === 'contact') {
        $table_name = $wpdb->prefix . 'contact_submissions';
        
        $job_id = intval($_POST['job_id']);
        $name = sanitize_text_field($_POST['contact_name']);
        $email = sanitize_email($_POST['contact_email']);
        $phone = sanitize_text_field($_POST['contact_phone']);
        $inquiry_type = sanitize_text_field($_POST['inquiry_type']);
        $message = sanitize_textarea_field($_POST['contact_message']);

        $wpdb->insert($table_name, [
            'job_id' => $job_id,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'inquiry_type' => $inquiry_type,
            'message' => $message
        ]);


        $job = $wpdb->get_row($wpdb->prepare("SELECT job_title FROM {$wpdb->prefix}jobs WHERE id=%d", $job_id));

        $data=[
            "Job Title" => $job ? $job->job_title : '',
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'inquiry_type' => $inquiry_type,
            'message' => $message
        ];

        send_inquiry_emails($data);

         echo '<!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

        <!-- Toast HTML -->
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
        <div id="liveToast" class="toast align-items-center text-bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
            <div class="toast-body">
                Your message has been sent successfully! We will get back to you soon.
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
        </div>

        <!-- Bootstrap JS Bundle (includes Popper) -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

        <!-- Toast JS -->
        <script>
        var toastEl = document.getElementById("liveToast");
        var toast = new bootstrap.Toast(toastEl);
        toast.show();

        // Redirect after 3 seconds
        setTimeout(() => {
            window.location = "'.get_permalink().'";
        }, 3000);
        </script>';
        exit;
    }

});

// =================== Job Applications Admin Page ===================
function jm_jobs_submissions_list() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'job_applications';
    $applications = $wpdb->get_results("SELECT * FROM $table_name ORDER BY applied_at DESC");

    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    ?>
    <style>
        .data_table_wrap th{
            background-color: #e53123c4;
            color: #fff;
            border-right: 1px solid #fff;
        }
        .data_table_wrap td{
            font-size: 15px;
            color: #3c3c3c !important;
        }
        .data_table_wrap td a{
            color: #e53123 !important;
        }
        .data_table_wrap .btn.btn-sm.btn-primary {
            background: #dcb104ff;
            color: #fff;
            font-weight: 500;
            margin-right: 10px;
            border: 0 !important;
        }
        .data_table_wrap span.badge.bg-secondary {
            background-color: #0080002b !important;
            padding: 10px;
            color: green;
        }
        .data_table_wrap thead{
            border: 0 !important;
        }
    </style>
 <?php
    echo '<div class="wrap bootstrap-wrapper mt-4">';
    echo '<h1 class="mb-4"><i class="bi bi-people-fill"></i> Job Applications</h1>';

    if ($applications) {
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped table-bordered table-hover align-middle data_table_wrap">';
        echo '<thead class="table-dark"><tr>
                <th>ID</th>
                <th>Job</th>
                <th>Applicant</th>
                <th>Email</th>
                <th>Contact</th>
                <th>Applied At</th>
                <th>Actions</th>
              </tr></thead><tbody>';

        foreach ($applications as $app) {
            $job = $wpdb->get_row($wpdb->prepare("SELECT job_title FROM {$wpdb->prefix}jobs WHERE id=%d", $app->job_id));

            echo '<tr id="row-' . $app->id . '">
                    <td>' . $app->id . '</td>
                    <td>' . ($job ? esc_html($job->job_title) : '<span class="text-muted">Deleted Job</span>') . '</td>
                    <td>' . esc_html($app->name) . '</td>
                    <td><a href="mailto:' . esc_attr($app->email) . '">' . esc_html($app->email) . '</a></td>
                    <td>' . esc_html($app->contact) . '</td>
                    <td>' . date('d M Y H:i', strtotime($app->applied_at)) . '</td>
                    <td>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#appModal' . $app->id . '">
                                <i class="bi bi-eye-fill"></i> View
                            </button>
                            <button class="btn btn-sm btn-danger jm-delete-btn" data-id="' . $app->id . '" data-type="application">
                                <i class="bi bi-trash"></i> Delete
                            </button>
                        </div>
                    </td>
                  </tr>';

            // Modal for viewing application details
            echo '
            <div class="modal fade" id="appModal' . $app->id . '" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content shadow-lg">
                        <div class="modal-header bg-primary text-white">
                            <h5 class="modal-title"><i class="bi bi-person-lines-fill"></i> Application Details</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <p><strong>Applicant Name:</strong> ' . esc_html($app->name) . '</p>
                                    <p><strong>Email:</strong> <a href="mailto:' . esc_attr($app->email) . '">' . esc_html($app->email) . '</a></p>
                                    <p><strong>Contact Number:</strong> ' . esc_html($app->contact) . '</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Job Applied For:</strong> ' . ($job ? esc_html($job->job_title) : 'Deleted Job') . '</p>
                                    <p><strong>Applied At:</strong> ' . date('d M Y H:i', strtotime($app->applied_at)) . '</p>
                                </div>
                            </div>
                            <hr>
                            <h6 class="fw-bold">Documents</h6>
                            <div class="d-flex flex-wrap">';

                                $has_docs = false;
                                for ($i = 1; $i <= 4; $i++) {
                                    $file_field = 'file' . $i;
                                    if (!empty($app->$file_field)) {
                                        $has_docs = true;
                                        echo '<a href="' . esc_url($app->$file_field) . '" target="_blank" class="btn btn-sm btn-outline-primary me-2 mb-2">
                                                <i class="bi bi-paperclip"></i> Document ' . $i . '
                                              </a>';
                                    }
                                }

                                if (!$has_docs) {
                                    echo '<span class="text-muted">No documents uploaded</span>';
                                }

            echo '</div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bi bi-x-circle"></i> Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>';
        }

        echo '</tbody></table></div>';
    } else {
        echo '<div class="alert alert-info"><i class="bi bi-info-circle"></i> No meeting bookings found.</div>';
    }

    echo '</div>';
}

// =================== Contact Submissions Admin Page ===================
function jm_contacts_list() {
    global $wpdb;
    $contacts_table = $wpdb->prefix . 'contact_submissions';
    $contacts = $wpdb->get_results("SELECT * FROM $contacts_table ORDER BY created_at DESC");

    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';

?>
    <style>
        .data_table_wrap th{
            background-color: #e53123c4;
            color: #fff;
            border-right: 1px solid #fff;
        }
        .data_table_wrap td{
            font-size: 15px;
            color: #3c3c3c !important;
        }
        .data_table_wrap td a{
            color: #e53123 !important;
        }
        .data_table_wrap .btn.btn-sm.btn-primary {
            background: #dcb104ff;
            color: #fff;
            font-weight: 500;
            margin-right: 10px;
            border: 0 !important;
        }
        .data_table_wrap span.badge.bg-secondary {
            background-color: #0080002b !important;
            padding: 10px;
            color: green;
        }
        .data_table_wrap thead{
            border: 0 !important;
        }
         .data_table_wrap .badge{
            padding: 10px !important;
        }
    </style>
 <?php

    echo '<div class="wrap bootstrap-wrapper mt-4">';
    echo '<h1 class="mb-4"><i class="bi bi-envelope-fill"></i> Contact Inquiries</h1>';

    if ($contacts) {
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped table-bordered table-hover align-middle data_table_wrap">';
        echo '<thead class="table-dark"><tr>
                <th>ID</th>
                <th>Job</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Inquiry Type</th>
                <th>Date</th>
                <th>Actions</th>
              </tr></thead><tbody>';

        foreach ($contacts as $contact) {
            $job = $wpdb->get_row($wpdb->prepare("SELECT job_title FROM {$wpdb->prefix}jobs WHERE id=%d", $contact->job_id));

            echo '<tr id="contact-row-' . $contact->id . '">
                    <td>' . $contact->id . '</td>
                    <td>' . ($job ? esc_html($job->job_title) : '<span class="text-muted">Deleted Job</span>') . '</td>
                    <td>' . esc_html($contact->name) . '</td>
                    <td><a href="mailto:' . esc_attr($contact->email) . '">' . esc_html($contact->email) . '</a></td>
                    <td>' . esc_html($contact->phone) . '</td>
                    <td><span class="badge bg-info">' . esc_html($contact->inquiry_type) . '</span></td>
                    <td>' . date('d M Y H:i', strtotime($contact->created_at)) . '</td>
                    <td>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal' . $contact->id . '">
                                <i class="bi bi-eye-fill"></i> View
                            </button>
                            <button class="btn btn-sm btn-danger jm-delete-btn" data-id="' . $contact->id . '" data-type="contact">
                                <i class="bi bi-trash"></i> Delete
                            </button>
                        </div>
                    </td>
                  </tr>';

            // Contact details modal
            echo '
            <div class="modal fade" id="contactModal' . $contact->id . '" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content shadow-lg">
                        <div class="modal-header bg-info text-white">
                            <h5 class="modal-title"><i class="bi bi-chat-square-text"></i> Contact Details</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <p><strong>Name:</strong> ' . esc_html($contact->name) . '</p>
                                    <p><strong>Email:</strong> <a href="mailto:' . esc_attr($contact->email) . '">' . esc_html($contact->email) . '</a></p>
                                    <p><strong>Phone:</strong> ' . esc_html($contact->phone) . '</p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Job:</strong> ' . ($job ? esc_html($job->job_title) : 'Deleted Job') . '</p>
                                    <p><strong>Inquiry Type:</strong> <span class="badge bg-info">' . esc_html($contact->inquiry_type) . '</span></p>
                                    <p><strong>Submitted At:</strong> ' . date('d M Y H:i', strtotime($contact->created_at)) . '</p>
                                </div>
                            </div>
                            <hr>
                            <h6 class="fw-bold">Message</h6>
                            <div class="p-3 bg-light rounded">
                                ' . nl2br(esc_html($contact->message)) . '
                            </div>
                        </div>
                        <div class="modal-footer">
                            <a href="mailto:' . esc_attr($contact->email) . '" class="btn btn-success">
                                <i class="bi bi-reply"></i> Reply via Email
                            </a>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="bi bi-x-circle"></i> Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>';
        }

        echo '</tbody></table></div>';
    } else {
        echo '<div class="alert alert-info"><i class="bi bi-info-circle"></i> No contact submissions found.</div>';
    }

    echo '</div>';
}


// =================== AJAX Delete Functions ===================
add_action('wp_ajax_jm_delete_application_ajax', 'jm_delete_ajax_callback');
add_action('wp_ajax_jm_delete_meeting_ajax', 'jm_delete_ajax_callback');
add_action('wp_ajax_jm_delete_contact_ajax', 'jm_delete_ajax_callback');

function jm_delete_ajax_callback() {
    global $wpdb;

    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized']);
    }

    $id = intval($_POST['id'] ?? 0);
    $type = sanitize_text_field($_POST['type'] ?? '');

    if ($id && $type) {
        $table_map = [
            'application' => $wpdb->prefix . 'job_applications',
            'meeting' => $wpdb->prefix . 'meeting_bookings',
            'contact' => $wpdb->prefix . 'contact_submissions'
        ];

        if (isset($table_map[$type])) {
            $deleted = $wpdb->delete($table_map[$type], ['id' => $id]);
            if ($deleted) {
                wp_send_json_success(['message' => ucfirst($type) . ' deleted successfully']);
            } else {
                wp_send_json_error(['message' => 'Delete failed']);
            }
        }
    }

    wp_send_json_error(['message' => 'Invalid parameters']);
}

// =================== Admin JavaScript for Delete Functions ===================
add_action('admin_footer', function() {
    if (isset($_GET['page']) && in_array($_GET['page'], ['jobs-manager-submissions', 'jobs-manager-meetings', 'jobs-manager-contacts'])) {
        ?>
        <script>
        document.addEventListener("DOMContentLoaded", function() {
            document.querySelectorAll(".jm-delete-btn").forEach(function(button) {
                button.addEventListener("click", function(e) {
                    e.preventDefault();

                    if (!confirm("Are you sure you want to delete this item?")) return;

                    var id = this.getAttribute("data-id");
                    var type = this.getAttribute("data-type");
                    var actionName = "jm_delete_" + type + "_ajax";

                    var formData = new FormData();
                    formData.append("action", actionName);
                    formData.append("id", id);
                    formData.append("type", type);

                    fetch(ajaxurl, {
                        method: "POST",
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            var rowId = type === 'application' ? 'row-' + id : type + '-row-' + id;
                            var row = document.getElementById(rowId);
                            if (row) row.remove();
                            alert(data.data.message);
                        } else {
                            alert(data.data.message || "Delete failed.");
                        }
                    })
                    .catch(error => {
                        console.error("Error:", error);
                        alert("An error occurred.");
                    });
                });
            });
        });
        </script>
        <?php
    }
});

// =================== Email Notifications (Optional Enhancement) ===================

/*
add_action('init', function() {
    // Send notification emails when forms are submitted
    if (isset($_POST['meeting_submit']) || isset($_POST['contact_submit']) || isset($_POST['apply_submit'])) {
        $admin_email = "test@yopmail.com";
        $site_name = get_bloginfo('name');
        
        if (isset($_POST['meeting_submit']) && isset($_POST['action_type']) && $_POST['action_type'] === 'schedule') {
            $subject = '[' . $site_name . '] New Meeting Booking';
            $message = "A new meeting has been booked.\n\n";
            $message .= "Name: " . sanitize_text_field($_POST['meeting_name']) . "\n";
            $message .= "Email: " . sanitize_email($_POST['meeting_email']) . "\n";
            $message .= "Phone: " . sanitize_text_field($_POST['meeting_phone']) . "\n";
            $message .= "Date: " . sanitize_text_field($_POST['meeting_date']) . "\n";
            $message .= "Time: " . sanitize_text_field($_POST['meeting_time']) . "\n";
            if (!empty($_POST['meeting_message'])) {
                $message .= "Message: " . sanitize_textarea_field($_POST['meeting_message']) . "\n";
            }
            $message .= "\nPlease check your admin panel for more details.";
            
            wp_mail($admin_email, $subject, $message);
        }
        
        if (isset($_POST['contact_submit']) && isset($_POST['action_type']) && $_POST['action_type'] === 'contact') {
            $subject = '[' . $site_name . '] New Contact Inquiry';
            $message = "A new contact inquiry has been received.\n\n";
            $message .= "Name: " . sanitize_text_field($_POST['contact_name']) . "\n";
            $message .= "Email: " . sanitize_email($_POST['contact_email']) . "\n";
            $message .= "Phone: " . sanitize_text_field($_POST['contact_phone']) . "\n";
            $message .= "Type: " . sanitize_text_field($_POST['inquiry_type']) . "\n";
            $message .= "Message: " . sanitize_textarea_field($_POST['contact_message']) . "\n\n";
            $message .= "Please check your admin panel to respond.";
            
            wp_mail($admin_email, $subject, $message);
        }
        
        if (isset($_POST['apply_submit']) && isset($_POST['action_type']) && $_POST['action_type'] === 'apply') {
            $subject = '[' . $site_name . '] New Job Application';
            $message = "A new job application has been received.\n\n";
            $message .= "Name: " . sanitize_text_field($_POST['applicant_name']) . "\n";
            $message .= "Email: " . sanitize_email($_POST['applicant_email']) . "\n";
            $message .= "Contact: " . sanitize_text_field($_POST['applicant_contact']) . "\n\n";
            $message .= "Please check your admin panel for more details and documents.";
            
            wp_mail($admin_email, $subject, $message);
        }
    }
}, 15); // Higher priority to run after form processing
*/

// =================== AJAX Handler for Meeting Status Updates ===================
add_action('wp_ajax_jm_update_meeting_status', 'jm_ajax_update_meeting_status');
function jm_ajax_update_meeting_status() {
    global $wpdb;
    
    // Security check
    if (!current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Unauthorized access']);
        return;
    }
    
    $meeting_id = intval($_POST['meeting_id'] ?? 0);
    $new_status = sanitize_text_field($_POST['status'] ?? '');
    
    // Validate status
    $allowed_statuses = ['scheduled', 'completed', 'cancelled'];
    if (!$meeting_id || !in_array($new_status, $allowed_statuses)) {
        wp_send_json_error(['message' => 'Invalid parameters']);
        return;
    }
    
    // Update status
    $updated = $wpdb->update(
        $wpdb->prefix . 'meeting_bookings',
        ['status' => $new_status],
        ['id' => $meeting_id],
        ['%s'],
        ['%d']
    );
    
    if ($updated !== false) {
        wp_send_json_success([
            'message' => 'Meeting status updated to ' . $new_status,
            'status' => $new_status
        ]);
    } else {
        wp_send_json_error(['message' => 'Failed to update status']);
    }
}

// =================== Enhanced Admin JavaScript ===================
add_action('admin_footer', function() {
    if (isset($_GET['page']) && in_array($_GET['page'], ['jobs-manager-submissions', 'jobs-manager-meetings', 'jobs-manager-contacts'])) {
        ?>
        <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Delete functionality
            document.querySelectorAll(".jm-delete-btn").forEach(function(button) {
                button.addEventListener("click", function(e) {
                    e.preventDefault();

                    if (!confirm("Are you sure you want to delete this item?")) return;

                    var id = this.getAttribute("data-id");
                    var type = this.getAttribute("data-type");
                    var actionName = "jm_delete_" + type + "_ajax";

                    var formData = new FormData();
                    formData.append("action", actionName);
                    formData.append("id", id);
                    formData.append("type", type);

                    fetch(ajaxurl, {
                        method: "POST",
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            var rowId = type === 'application' ? 'row-' + id : type + '-row-' + id;
                            var row = document.getElementById(rowId);
                            if (row) {
                                row.style.transition = "opacity 0.3s ease";
                                row.style.opacity = "0";
                                setTimeout(function() {
                                    row.remove();
                                }, 300);
                            }
                            
                            // Show success message
                            var alertDiv = document.createElement('div');
                            alertDiv.className = 'alert alert-success alert-dismissible fade show';
                            alertDiv.innerHTML = '<strong>Success!</strong> ' + data.data.message + 
                                '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                            document.querySelector('.wrap').insertBefore(alertDiv, document.querySelector('.wrap').firstChild);
                        } else {
                            alert(data.data.message || "Delete failed.");
                        }
                    })
                    .catch(error => {
                        console.error("Error:", error);
                        alert("An error occurred while deleting.");
                    });
                });
            });

            // Status update functionality for meetings
            document.querySelectorAll(".jm-status-btn").forEach(function(button) {
                button.addEventListener("click", function(e) {
                    e.preventDefault();

                    var meetingId = this.getAttribute("data-id");
                    var status = this.getAttribute("data-status");

                    if (!confirm("Are you sure you want to mark this meeting as " + status + "?")) return;

                    var formData = new FormData();
                    formData.append("action", "jm_update_meeting_status");
                    formData.append("meeting_id", meetingId);
                    formData.append("status", status);

                    fetch(ajaxurl, {
                        method: "POST",
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Update the badge in the table
                            var statusBadge = document.querySelector('#meeting-row-' + meetingId + ' .badge');
                            if (statusBadge) {
                                statusBadge.className = 'badge bg-' + (status === 'completed' ? 'primary' : 'danger');
                                statusBadge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                            }
                            
                            // Update the modal badge
                            var modalBadge = document.querySelector('#meetingModal' + meetingId + ' .badge');
                            if (modalBadge) {
                                modalBadge.className = 'badge bg-' + (status === 'completed' ? 'primary' : 'danger');
                                modalBadge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                            }

                            // Close the modal
                            var modal = bootstrap.Modal.getInstance(document.getElementById('meetingModal' + meetingId));
                            if (modal) modal.hide();

                            // Show success message
                            var alertDiv = document.createElement('div');
                            alertDiv.className = 'alert alert-success alert-dismissible fade show';
                            alertDiv.innerHTML = '<strong>Success!</strong> ' + data.data.message + 
                                '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                            document.querySelector('.wrap').insertBefore(alertDiv, document.querySelector('.wrap').firstChild);
                        } else {
                            alert(data.data.message || "Status update failed.");
                        }
                    })
                    .catch(error => {
                        console.error("Error:", error);
                        alert("An error occurred while updating status.");
                    });
                });
            });
        });
        </script>
        <?php
    }
});

// =================== Additional CSS for Better UI ===================
add_action('admin_head', function() {
    if (isset($_GET['page']) && strpos($_GET['page'], 'jobs-manager') !== false) {
        ?>
        <style>
        .bootstrap-wrapper {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .btn-group .btn {
            margin: 0 2px;
        }
        .modal-content {
            border: none;
            border-radius: 15px;
        }
        .alert {
            border: none;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .badge {
            font-size: 0.75em;
            padding: 0.5em 0.75em;
        }
        .table td, .table th {
            vertical-align: middle;
        }
        .btn-sm {
            padding: 0.375rem 0.75rem;
            font-size: 0.875rem;
        }
        </style>
        <?php
    }
});

// =================== Error Handling for Form Submissions ===================
add_action('wp_footer', function() {
    if (is_page() && has_shortcode(get_post()->post_content, 'job_portal')) {
        ?>
        <script>
        // Enhanced form validation
        document.addEventListener('DOMContentLoaded', function() {
            // File size and type validation
            document.querySelectorAll('input[type="file"]').forEach(function(input) {
                input.addEventListener('change', function() {
                    var file = this.files[0];
                    if (file) {
                        // Check file size (10MB limit)
                        if (file.size > 10485760) {
                            alert('File size should not exceed 10MB');
                            this.value = '';
                            return;
                        }
                        
                        // Check file type
                        var allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
                        if (!allowedTypes.includes(file.type)) {
                            alert('Please upload only PDF or Word documents');
                            this.value = '';
                            return;
                        }
                    }
                });
            });

            // Phone number validation
            document.querySelectorAll('input[pattern="\\d{10,15}"]').forEach(function(input) {
                input.addEventListener('input', function() {
                    this.value = this.value.replace(/[^\d]/g, '');
                });
            });

            // Date validation for meeting booking
            var dateInputs = document.querySelectorAll('input[type="date"]');
            dateInputs.forEach(function(input) {
                var today = new Date();
                var tomorrow = new Date(today);
                tomorrow.setDate(tomorrow.getDate() + 1);
                input.min = tomorrow.toISOString().split('T')[0];
            });
        });
        </script>
        <?php
    }
});

// =================== Form Processing Error Handling ===================
add_action('init', function() {
    if (isset($_POST['apply_submit']) || isset($_POST['meeting_submit']) || isset($_POST['contact_submit'])) {
        // Add error handling wrapper
        set_error_handler(function($severity, $message, $file, $line) {
            error_log("Job Portal Error: $message in $file on line $line");
            return true;
        });

        // Restore error handler after processing
        register_shutdown_function(function() {
            restore_error_handler();
        });
    }
}, 1); // Very early priority





// =================== Meeting Bookings Admin Page ===================




function jm_meetings_list() {
    global $wpdb;
    $meetings_table = $wpdb->prefix . 'meeting_bookings';
    $meetings = $wpdb->get_results("SELECT * FROM $meetings_table ORDER BY meeting_date DESC, meeting_time DESC");

    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">';
    echo '<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">';
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
?>
    <style>
        .data_table_wrap th{
            background-color: #e53123c4;
            color: #fff;
            border-right: 1px solid #fff;
        }
        .data_table_wrap td a{
            color: #e53123 !important;
        }
        .data_table_wrap td{
            font-size: 15px;
            color: #3c3c3c !important;
        }
        .data_table_wrap .btn.btn-sm.btn-primary {
            background: #dcb104ff;
            color: #fff;
            font-weight: 500;
            margin-right: 10px;
            border: 0 !important;
        }
        .data_table_wrap span.badge.bg-secondary {
            background-color: #0080002b !important;
            padding: 10px;
            color: green;
        }
        .data_table_wrap thead{
            border: 0 !important;
        }
        .badge{
            padding: 10px !important;
        }
    </style>
 <?php
    echo '<div class="wrap bootstrap-wrapper mt-4">';
    echo '<h1 class="mb-4"><i class="bi bi-calendar-check"></i> Meeting Bookings</h1>';

    if ($meetings) {
        echo '<div class="table-responsive">';
        echo '<table class="table table-striped table-bordered table-hover align-middle data_table_wrap">';
        echo '<thead class="table-dark"><tr>
                <th>ID</th>
                <th>Job</th>
                <th>Candidate</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Date & Time</th>
                <th>Status</th>
                <th>Actions</th>
              </tr></thead><tbody>';

        foreach ($meetings as $meeting) {
            $job = $wpdb->get_row($wpdb->prepare("SELECT job_title FROM {$wpdb->prefix}jobs WHERE id=%d", $meeting->job_id));
            $status_class = ($meeting->status === 'scheduled') ? 'success' : (($meeting->status === 'completed') ? 'primary' : 'danger');

            echo '<tr id="meeting-row-' . $meeting->id . '">
                    <td>' . $meeting->id . '</td>
                    <td>' . ($job ? esc_html($job->job_title) : '<span class="text-muted">Deleted Job</span>') . '</td>
                    <td>' . esc_html($meeting->name) . '</td>
                    <td><a href="mailto:' . esc_attr($meeting->email) . '">' . esc_html($meeting->email) . '</a></td>
                    <td>' . esc_html($meeting->phone) . '</td>
                    <td>' . date('d M Y', strtotime($meeting->meeting_date)) . '<br><small>' . date('h:i A', strtotime($meeting->meeting_time)) . '</small></td>
                    <td><span class="badge bg-' . $status_class . '">' . esc_html(ucfirst($meeting->status)) . '</span></td>
                    <td>
                        <div class="btn-group">
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#meetingModal' . $meeting->id . '">
                                <i class="bi bi-eye-fill"></i> View
                            </button>
                            <button class="btn btn-sm btn-danger jm-delete-btn" data-id="' . $meeting->id . '" data-type="meeting">
                                <i class="bi bi-trash"></i> Delete
                            </button>
                        </div>
                    </td>
                  </tr>';

            // Meeting details modal
            echo '<div class="modal fade" id="meetingModal' . $meeting->id . '" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered">
                        <div class="modal-content shadow-lg">
                            <div class="modal-header bg-success text-white">
                                <h5 class="modal-title"><i class="bi bi-calendar-event"></i> Meeting Details</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <p><strong>Candidate Name:</strong> ' . esc_html($meeting->name) . '</p>
                                        <p><strong>Email:</strong> <a href="mailto:' . esc_attr($meeting->email) . '">' . esc_html($meeting->email) . '</a></p>
                                        <p><strong>Phone:</strong> ' . esc_html($meeting->phone) . '</p>
                                        <p><strong>Status:</strong> <span class="badge bg-' . $status_class . '">' . esc_html(ucfirst($meeting->status)) . '</span></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Job:</strong> ' . ($job ? esc_html($job->job_title) : 'Deleted Job') . '</p>
                                        <p><strong>Meeting Date:</strong> ' . date('d M Y', strtotime($meeting->meeting_date)) . '</p>
                                        <p><strong>Meeting Time:</strong> ' . date('h:i A', strtotime($meeting->meeting_time)) . '</p>
                                        <p><strong>Booked At:</strong> ' . date('d M Y H:i', strtotime($meeting->created_at)) . '</p>
                                    </div>
                                </div>
                                <hr>
                                <h6 class="fw-bold">Message</h6>
                                <p>' . (empty($meeting->message) ? '<em>No message provided</em>' : nl2br(esc_html($meeting->message))) . '</p>
                            </div>
                            <div class="modal-footer">
                                <div class="btn-group">
                                    <button type="button" class="btn btn-warning btn-sm jm-status-btn" data-id="' . $meeting->id . '" data-status="completed">
                                        <i class="bi bi-check-circle"></i> Mark Complete
                                    </button>
                                    <button type="button" class="btn btn-danger btn-sm jm-status-btn" data-id="' . $meeting->id . '" data-status="cancelled">
                                        <i class="bi bi-x-circle"></i> Cancel
                                    </button>
                                </div>
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                    <i class="bi bi-x-circle"></i> Close
                                </button>
                            </div>
                        </div>
                    </div>
                  </div>';
        }

        echo '</tbody></table></div>';
    } else {
        echo '<div class="alert alert-info"><i class="bi bi-info-circle"></i> No meeting bookings found.</div>';
    }

    echo '</div>'; // Close wrap div
}





