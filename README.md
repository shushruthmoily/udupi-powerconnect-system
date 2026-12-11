\# Udupi PowerConnect

\### Electricity Complaint Management System



Udupi PowerConnect is a web-based electricity complaint management system developed using PHP and MySQL.



The system provides a digital platform for citizens to report electricity-related complaints and electrical issues. It also provides separate modules for citizens, linemen, and administrators to support complaint management and communication.



\### Project Details



\- \*\*Project Name:\*\* Udupi PowerConnect

\- \*\*Project Type:\*\* Web Application

\- \*\*Backend:\*\* PHP

\- \*\*Database:\*\* MySQL

\- \*\*Frontend:\*\* HTML, CSS, JavaScript

\- \*\*Development Environment:\*\* XAMPP



\## Features



\### Citizen Module

\- Citizen registration and login.

\- Submit electricity complaints.

\- Report electrical issues with photos.

\- Share location details using latitude and longitude.

\- View power announcements.



\### Lineman Module

\- Separate lineman login.

\- Dedicated lineman dashboard.



\### Admin Module

\- Secure admin login.

\- Manage citizen information.

\- Add, edit, and delete linemen.

\- Manage electricity complaints.

\- Manage reported electrical issues.

\- Publish power announcements.



\## Technologies Used



| Technology | Purpose |

|---|---|

| HTML5 | Webpage structure |

| CSS3 | Website styling |

| JavaScript | Client-side functionality |

| PHP | Backend development |

| MySQL | Database management |

| XAMPP | Local development server |

| phpMyAdmin | Database administration |

| Visual Studio Code | Code editor |



\## Project Structure



udupipowerconnect/

│

├── admin/

├── citizen/

├── lineman/

├── config/

├── css/

├── js/

├── uploads/

├── screenshots/

│

├── index.php

├── login.php

├── register.php

├── README.md

└── .gitignore



\## Installation \& Setup



Follow these steps to run the project locally.



\### Prerequisites

\- XAMPP

\- Web browser

\- Code editor (VS Code recommended)



\### Steps



1\. Install and open XAMPP.

2\. Start Apache and MySQL.

3\. Copy the project folder into the `htdocs` directory.

4\. Open phpMyAdmin.

5\. Create a MySQL database for the project.

6\. Import the project database SQL file.

7\. Configure the database connection.

8\. Open the project in your browser.



\### Local URL



http://localhost/udupipowerconnect/



\### Database Setup

1\. Open phpMyAdmin.

2\. Create a new database named `udupi\_powerconnect`.

3\. Select the newly created database.

4\. Import the `database.sql` file into the `udupi_powerconnect` database using phpMyAdmin.

5\. Configure the database connection in `config/database.php`.

### Database Configuration

1. Navigate to the `config` folder.
2. Copy `database.example.php`.
3. Rename the copied file to `database.php`.
4. Update the database username and password according to your local MySQL configuration.
5. Save the file.


\### Database Tables



The project database contains the following tables:



\- admins

\- citizens

\- complaints

\- linemen

\- power\_announcements

\- reported\_issues



## Screenshots

### 1. Home Page
![Home Page](screenshots/home.png)

### 2. Citizen Registration
![Citizen Registration](screenshots/citizen-registration.png)

### 3. Citizen Login
![Citizen Login](screenshots/citizen-login.png)

### 4. Citizen Dashboard
![Citizen Dashboard](screenshots/citizen-dashboard.png)

### 5. Complaint Submission
![Complaint Submission](screenshots/complaint-submission.png)

### 6. Electrical Issue Reporting
![Electrical Issue Reporting](screenshots/issue-reporting.png)

### 7. Lineman Dashboard
![Lineman Dashboard](screenshots/lineman-dashboard.png)

### 8. Admin Dashboard
![Admin Dashboard](screenshots/admin-dashboard.png)


\## Security



The project includes security-related measures such as:



\- Separate login modules for different user roles.

\- Session-based authentication.

\- Protected access to authorized pages.

\- Database connection configuration kept separate from application files.

\- Input validation and database query handling.



\## Future Enhancements



The following improvements can be considered for future versions:



\- Android and iOS mobile application.

\- SMS and email notifications.

\- Live complaint tracking.

\- Google Maps integration.

\- Complaint analytics and reporting.



\## License



This project is currently developed as a personal portfolio project.



