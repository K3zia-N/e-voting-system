<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kabarak University Voting System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        :root {
            --maroon: #800000;
            --maroon-light: #9a3333;
            --white: #ffffff;
            --yellow: #FFD700;
            --green: #006400;
            --green-light: #228B22;
            --gray-light: #f5f5f5;
            --gray: #e0e0e0;
            --gray-dark: #333;
        }
        
        body {
            background: linear-gradient(135deg, var(--gray-light) 0%, #fff 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background-image: url('https://images.unsplash.com/photo-1551135049-8a33b2fb2f61?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            background-blend-mode: overlay;
            background-color: rgba(255, 255, 255, 0.9);
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .university-logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .university-logo i {
            font-size: 2.5rem;
            color: var(--maroon);
        }
        
        .header h1 {
            color: var(--maroon);
            font-size: 2.8rem;
            margin-bottom: 10px;
            position: relative;
            display: inline-block;
        }
        
        .header h1:after {
            content: '';
            position: absolute;
            width: 70%;
            height: 4px;
            background: linear-gradient(to right, var(--maroon), var(--yellow), var(--green));
            bottom: -10px;
            left: 15%;
            border-radius: 2px;
        }
        
        .header p {
            color: var(--gray-dark);
            font-size: 1.2rem;
            margin-top: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
            line-height: 1.6;
        }
        
        .status-selection {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 40px;
            margin-top: 40px;
        }
        
        .status-card {
            background: var(--white);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(128, 0, 0, 0.1);
            width: 320px;
            padding: 40px 30px;
            text-align: center;
            transition: all 0.3s ease;
            border: 3px solid transparent;
            position: relative;
            overflow: hidden;
        }
        
        .status-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(128, 0, 0, 0.2);
            border-color: var(--maroon);
        }
        
        .status-card:before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(to right, var(--maroon), var(--yellow), var(--green));
        }
        
        .status-icon {
            font-size: 4rem;
            margin-bottom: 25px;
            color: var(--maroon);
        }
        
        .status-card h2 {
            color: var(--maroon);
            font-size: 1.8rem;
            margin-bottom: 15px;
        }
        
        .status-card p {
            color: var(--gray-dark);
            line-height: 1.6;
            margin-bottom: 30px;
            font-size: 1rem;
        }
        
        .btn {
            display: inline-block;
            background: var(--maroon);
            color: var(--white);
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.3s ease;
            border: 2px solid var(--maroon);
            cursor: pointer;
        }
        
        .btn:hover {
            background: var(--maroon-light);
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(128, 0, 0, 0.3);
        }
        
        .btn-admin {
            background: var(--green);
            border-color: var(--green);
        }
        
        .btn-admin:hover {
            background: var(--green-light);
            box-shadow: 0 5px 15px rgba(0, 100, 0, 0.3);
        }
        
        .setup-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 40px;
            border-left: 5px solid var(--yellow);
        }
        
        .setup-info h3 {
            color: var(--maroon);
            margin-bottom: 10px;
        }
        
        .setup-info ul {
            list-style: none;
            padding-left: 20px;
        }
        
        .setup-info li {
            margin-bottom: 8px;
            color: var(--gray-dark);
        }
        
        .setup-info li i {
            color: var(--green);
            margin-right: 10px;
        }
        
        .footer {
            text-align: center;
            margin-top: 50px;
            color: var(--gray-dark);
            font-size: 0.9rem;
            border-top: 1px solid var(--gray);
            padding-top: 20px;
        }
        
        @media (max-width: 768px) {
            .status-selection {
                flex-direction: column;
                align-items: center;
            }
            
            .header h1 {
                font-size: 2.2rem;
            }
            
            .header p {
                font-size: 1rem;
            }
            
            .container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="university-logo">
                <i class="fas fa-university"></i>
                <h1>Kabarak University Voting System</h1>
            </div>
            <p>Exercise your democratic right to vote for your preferred candidates in the Student Council Elections. Choose your status to proceed.</p>
        </div>
        
        <div class="status-selection">
            <div class="status-card">
                <div class="status-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <h2>USER / VOTER</h2>
                <p>Access your voting dashboard using your unique Voter ID provided by the administration. Cast your vote for your preferred candidates in various elective positions.</p>
                <a href="voter-login.php?force=1" class="btn">Continue as Voter</a>
            </div>
            
            <div class="status-card">
                <div class="status-icon">
                    <i class="fas fa-user-shield"></i>
                </div>
                <h2>ADMINISTRATOR</h2>
                <p>Access the administrator panel to manage elections, candidates, voters, and view real-time results. Administrative privileges required.</p>
                <a href="admin-login.php?force=1" class="btn btn-admin">Continue as Admin</a>
            </div>
        </div>
        
        <div class="setup-info">
            <h3><i class="fas fa-info-circle"></i> First Time Setup Instructions:</h3>
            <ul>
                <li><i class="fas fa-check-circle"></i> 1. Save all files in your project folder</li>
                <li><i class="fas fa-check-circle"></i> 2. Visit <a href="setup-database.php">setup-database.php</a> to create database</li>
                <li><i class="fas fa-check-circle"></i> 3. Admin Login: username = 'admin', password = 'admin123'</li>
                <li><i class="fas fa-check-circle"></i> 4. Create your first election, positions, and voters</li>
                <li><i class="fas fa-check-circle"></i> 5. Add candidates to positions and start voting!</li>
            </ul>
        </div>
        
        <div class="footer">
            <p>&copy; 2023 Kabarak University Voting System | Secure Digital Voting Platform</p>
            <p style="margin-top: 10px; font-size: 0.8rem; color: #666;">
                <i class="fas fa-shield-alt"></i> This system uses secure encryption and authentication protocols
            </p>
        </div>
    </div>

    <script>
        // Simple animation on page load
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.status-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>
</body>
</html>
