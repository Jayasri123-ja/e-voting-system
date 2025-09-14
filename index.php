<?php
// Include configuration and database files
include_once 'includes/config.php';
include_once 'includes/database.php';
include_once 'includes/hashchain.php';

// Initialize database connection
$database = new Database();
$db = $database->getConnection();

// Get election statistics for the homepage
$voterQuery = "SELECT COUNT(*) as total, SUM(has_voted) as voted FROM voters";
$voterStmt = $db->prepare($voterQuery);
$voterStmt->execute();
$voterStats = $voterStmt->fetch(PDO::FETCH_ASSOC);

// Get leading candidate for display
$candidateQuery = "SELECT c.name, c.party, COUNT(v.id) as votes 
                   FROM candidates c 
                   LEFT JOIN votes v ON c.id = v.candidate_id 
                   GROUP BY c.id 
                   ORDER BY votes DESC LIMIT 1";
$candidateStmt = $db->prepare($candidateQuery);
$candidateStmt->execute();
$leadingCandidate = $candidateStmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FaceChain - Secure E-Voting System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        :root {
            --primary: #2c3e50;
            --secondary: #3498db;
            --accent: #e74c3c;
            --light: #ecf0f1;
            --dark: #2c3e50;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            color: #333;
            line-height: 1.6;
        }
        
        /* Header Navigation */
        .header-nav {
            background: var(--primary);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .logo {
            color: white;
            font-size: 1.8rem;
            font-weight: bold;
            text-decoration: none;
        }
        
        .nav-buttons {
            display: flex;
            gap: 15px;
        }
        
        .nav-btn {
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .nav-btn.primary {
            background: var(--secondary);
            color: white;
        }
        
        .nav-btn.primary:hover {
            background: #2980b9;
        }
        
        .nav-btn.secondary {
            background: transparent;
            border: 2px solid white;
            color: white;
        }
        
        .nav-btn.secondary:hover {
            background: white;
            color: var(--primary);
        }
        
        .hero {
            background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d);
            color: white;
            padding: 100px 20px 80px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            z-index: 1;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        
        .hero-description {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 15px;
            margin: 30px auto;
            max-width: 900px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        
        .hero-description h2 {
            font-size: 1.8rem;
            margin-bottom: 15px;
            color: #fff;
        }
        
        .hero-description p {
            font-size: 1.2rem;
            line-height: 1.7;
            margin-bottom: 15px;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }
        
        .hero p {
            font-size: 1.3rem;
            max-width: 800px;
            margin: 0 auto 40px;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
        }
        
        .get-started-btn {
            background: #3498db;
            color: white;
            padding: 18px 35px;
            text-decoration: none;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: bold;
            transition: all 0.3s;
            display: inline-block;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            margin-top: 20px;
        }
        
        .get-started-btn:hover {
            background: #2980b9;
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.3);
        }
        
        .stats-section {
            padding: 60px 20px;
            background: white;
        }
        
        .stats-bar {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 30px 0;
            flex-wrap: wrap;
        }
        
        .stat {
            background: var(--light);
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            min-width: 180px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 5px;
            color: var(--primary);
        }
        
        .stat-label {
            font-size: 1rem;
            color: #7f8c8d;
        }
        
        .features {
            padding: 80px 20px;
            background: white;
        }
        
        
        .section-title {
            text-align: center;
            margin-bottom: 60px;
            color: var(--dark);
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            margin-bottom: 15px;
            position: relative;
            display: inline-block;
        }
        
        .section-title h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--secondary);
            border-radius: 2px;
        }
        
        .section-title p {
            font-size: 1.2rem;
            color: #7f8c8d;
            max-width: 700px;
            margin: 0 auto;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }
        
        .feature-card {
            text-align: center;
            padding: 40px 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            transition: all 0.3s;
            border: 1px solid #eee;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .feature-icon {
            font-size: 3.5rem;
            margin-bottom: 25px;
            color: var(--secondary);
        }
        
        .feature-card h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: var(--dark);
            text-align: center;
        }
        
        .feature-card p {
            color: #7f8c8d;
            line-height: 1.7;
            text-align: center;
        }
        
        .how-it-works {
            padding: 80px 20px;
            background: #f8f9fa;
        }
        
        .steps {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin-top: 50px;
            flex-wrap: wrap;
        }
        
        .step {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            text-align: center;
            max-width: 250px;
            position: relative;
        }
        
        .step-number {
            position: absolute;
            top: -20px;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 40px;
            background: var(--secondary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
        }
        
        .step-icon {
            font-size: 2.5rem;
            margin: 20px 0;
            color: var(--secondary);
        }
        
        .step h3 {
            margin-bottom: 15px;
            color: var(--dark);
        }
        
        .step p {
            color: #7f8c8d;
            font-size: 0.95rem;
        }
        
        .blockchain-info {
            padding: 80px 20px;
            background: var(--primary);
            color: white;
        }
        
        .blockchain-content {
            max-width: 1000px;
            margin: 0 auto;
            text-align: center;
        }
        
        .blockchain-content h2 {
            font-size: 2.5rem;
            margin-bottom: 30px;
        }
        
        .blockchain-features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }
        
        .blockchain-feature {
            background: rgba(255, 255, 255, 0.1);
            padding: 30px;
            border-radius: 15px;
            backdrop-filter: blur(10px);
        }
        
        .blockchain-feature h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: #3498db;
        }
        
        footer {
            background: #2c3e50;
            color: white;
            text-align: center;
            padding: 50px 20px;
        }
        
        .footer-content {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin: 30px 0;
            flex-wrap: wrap;
        }
        
        .footer-links a {
            color: #ecf0f1;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-links a:hover {
            color: #3498db;
        }
        
        .copyright {
            margin-top: 30px;
            color: #bdc3c7;
            font-size: 0.9rem;
        }
        
        @media (max-width: 768px) {
            .header-nav {
                flex-direction: column;
                gap: 15px;
                padding: 15px;
            }
            
            .nav-buttons {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .hero-description {
                padding: 20px;
            }
            
            .hero-description h2 {
                font-size: 1.5rem;
            }
            
            .hero-description p {
                font-size: 1rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
            
            .stats-bar {
                gap: 15px;
            }
            
            .stat {
                min-width: 140px;
                padding: 20px;
            }
            
            .stat-number {
                font-size: 2rem;
            }
            
            .get-started-btn {
                padding: 15px 25px;
                font-size: 1rem;
            }
            
            .section-title h2 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header Navigation -->
    <header class="header-nav">
        <a href="index.php" class="logo">FaceChain</a>
        <div class="nav-buttons">
            <a href="vote.php" class="nav-btn primary">Cast Your Vote</a>
            <a href="register.php" class="nav-btn secondary">Voter Registration</a>
            <a href="dashboard.php" class="nav-btn secondary">View Results</a>
        </div>
    </header>

    <div class="hero">
        <div class="hero-content">
            <h1>FaceChain E-Voting System</h1>
            
            <div class="hero-description">
                <h2>Secure E Voting with Blockchain</h2>
                <p>FaceChain is a secure E-Voting platform that combines real-time facial recognition for voter authentication with a permissioned blockchain hash chain to ensure vote integrity and prevent tampering, creating a verifiable and transparent digital voting environment.</p>
                <a href="register.php" class="get-started-btn">Get Started</a>
            </div>
        </div>
    </div>

    <section class="blockchain-info">
        <div class="blockchain-content">
            <h2>How Our Blockchain Technology Works</h2>
            <p>Our permissioned blockchain ensures that only authorized nodes can participate in the consensus process, making the system both secure and efficient.</p>
            
            <div class="blockchain-features">
                <div class="blockchain-feature">
                    <h3>Immutable Records</h3>
                    <p>Once a vote is recorded on the blockchain, it cannot be altered or deleted, ensuring the integrity of the election.</p>
                </div>
                
                <div class="blockchain-feature">
                    <h3>Transparent Verification</h3>
                    <p>Voters can verify that their vote was counted correctly without revealing their identity or voting choice.</p>
                </div>
                
                <div class="blockchain-feature">
                    <h3>Distributed Consensus</h3>
                    <p>Multiple nodes validate each transaction, eliminating single points of failure and preventing fraud.</p>
                </div>
            </div>
        </div>
    </section>
    
    <footer>
        <div class="footer-content">
            <h3>FaceChain E-Voting System</h3>
            <p>Secure Digital Elections for the Modern World</p>
            
            <div class="copyright">
                <p>© 2024 FaceChain. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>