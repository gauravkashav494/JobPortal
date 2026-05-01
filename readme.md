# Complete Candidate Job Portal with Calendar Scheduling

This WordPress plugin provides a full-featured job portal system with employer and candidate management, calendar scheduling, and contact forms. It is designed for easy integration and management within the WordPress admin dashboard, using Bootstrap for a modern UI and JavaScript for validation.

## Features

- **Job Listings Management**: Create, read, update, and delete job postings with details like company name, logo, job title, location, type, department, salary range, description, key skills, and application deadline.
- **Job Applications**: Candidates can apply for jobs, upload multiple files, and their applications are stored in a dedicated table.
- **Employer Portal**: Employers can view total and today’s applications, manage meeting bookings, and see application details in a dashboard with statistics.
- **Calendar Scheduling**: Both candidates and employers can book meetings, with date and time selection, and all bookings are stored in the database.
- **Contact Forms**: Separate contact forms for candidates and employers, with inquiry type and file uploads, all submissions stored for review.
- **Admin Dashboard Integration**: Custom admin menus for managing jobs, applications, meetings, and contacts.
- **Bootstrap UI**: Uses Bootstrap 5 for responsive, modern design in the admin area.
- **JavaScript Validation**: Client-side form validation for a better user experience.

## Database Tables
- `jobs`: Stores job postings.
- `job_applications`: Stores candidate applications.
- `meeting_bookings`: Stores candidate meeting bookings.
- `contact_submissions`: Stores candidate contact form submissions.
- `employer_meeting_bookings`: Stores employer meeting bookings.
- `employer_contact_bookings`: Stores employer contact form submissions.

## File Structure
- `custom-job-portal.php`: Main plugin file containing all core logic, hooks, and admin UI.
- `jobportal.js`: JavaScript for Bootstrap form validation.
- `readme.md`: Plugin documentation.

## Installation
1. Copy the plugin folder to your WordPress `wp-content/plugins` directory.
2. Activate the plugin from the WordPress admin dashboard.
3. The plugin will automatically create the required database tables on activation.

## Usage
- Access the job portal features from the WordPress admin menu.
- Add, edit, or delete jobs and manage applications.
- Use the employer portal for meeting bookings and contact management.

## Requirements
- WordPress 5.0 or higher
- PHP 7.0 or higher

## Credits
- Bootstrap 5 (CDN)
- jQuery (WordPress built-in)

## Job Portal - Sample Live Preview

**URL:** [https://oneeyegps.com/jobportal/](https://oneeyegps.com/jobportal/)

---

Created by [Netweb](https://netwebtechnologies.com)
