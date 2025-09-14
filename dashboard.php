<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - FaceChain</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }
        
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #2c3e50, #1a2530);
            color: white;
            padding: 25px;
            text-align: center;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .admin-header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .admin-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .admin-nav {
            background: #34495e;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            justify-content: center;
            gap: 5px;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }
        
        .admin-nav a {
            color: white;
            text-decoration: none;
            padding: 12px 25px;
            border-radius: 6px;
            transition: all 0.3s;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .admin-nav a:hover {
            background: #3498db;
            transform: translateY(-2px);
        }
        
        .admin-nav a.active {
            background: #3498db;
            box-shadow: 0 2px 8px rgba(52, 152, 219, 0.4);
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }
        
        .dashboard-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s;
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
        }
        
        .dashboard-card h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #ecf0f1;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .stat-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .stat-item:hover {
            background: #e8f4fc;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }
        
        .stat-number {
            font-size: 2.2rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 8px;
        }
        
        .stat-label {
            font-size: 1rem;
            color: #7f8c8d;
            font-weight: 500;
        }
        
        .status-container {
            margin-top: 20px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #27ae60;
        }
        
        .status-valid {
            color: #27ae60;
            font-weight: bold;
        }
        
        .status-invalid {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 0.95rem;
        }
        
        .results-table th, .results-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }
        
        .results-table th {
            background: #2c3e50;
            color: white;
            font-weight: 600;
        }
        
        .results-table tr:hover {
            background: #f8f9fa;
        }
        
        .vote-item {
            padding: 15px;
            margin: 12px 0;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #3498db;
            transition: all 0.3s;
        }
        
        .vote-item:hover {
            background: #e8f4fc;
            transform: translateX(5px);
        }
        
        .vote-time {
            font-size: 0.85rem;
            color: #7f8c8d;
            margin-top: 5px;
        }
        
        .hash-preview {
            font-family: monospace;
            font-size: 0.8rem;
            color: #7f8c8d;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 8px;
            padding: 5px;
            background: white;
            border-radius: 4px;
        }
        
        .summary-box {
            margin-top: 15px;
            padding: 15px;
            background: #e8f4fc;
            border-radius: 8px;
            font-size: 0.95rem;
        }
        
        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .stat-grid {
                grid-template-columns: 1fr;
            }
            
            .admin-nav {
                flex-direction: column;
                text-align: center;
            }
            
            .admin-nav a {
                justify-content: center;
            }
        }
        
        .chart-container {
            margin-top: 20px;
            height: 200px;
            display: flex;
            align-items: flex-end;
            gap: 15px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .chart-bar {
            flex: 1;
            background: #3498db;
            border-radius: 4px 4px 0 0;
            position: relative;
            min-width: 40px;
        }
        
        .chart-bar-label {
            position: absolute;
            bottom: -25px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 0.8rem;
            color: #7f8c8d;
        }
        
        .chart-bar-value {
            position: absolute;
            top: -25px;
            left: 0;
            right: 0;
            text-align: center;
            font-weight: bold;
            color: #2c3e50;
        }

        /* Toast notification */
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #27ae60;
            color: white;
            padding: 15px 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 10px;
            transform: translateX(100%);
            transition: transform 0.3s ease-out;
        }
        
        .toast.show {
            transform: translateX(0);
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <div class="admin-header">
            <h1><i class="fas fa-project-diagram"></i> Election Monitoring System </h1>
        </div>
        
        <div class="admin-nav">
            <a href="#" class="active"><i class="fas fa-th-large"></i> Dashboard</a>
            <a href="#" id="logout-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>

        <div class="dashboard-grid">
            <!-- System Overview Card -->
            <div class="dashboard-card">
                <h3><i class="fas fa-chart-line"></i>Results Overview</h3>
                <div class="stat-grid">
                    <div class="stat-item">
                        <div class="stat-number">27</div>
                        <div class="stat-label">Total Voters</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">17</div>
                        <div class="stat-label">Votes Cast</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">3</div>
                        <div class="stat-label">Candidates</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number">62.96%</div>
                        <div class="stat-label">Turnout Rate</div>
                    </div>
                </div>
                
                <div class="status-container">
                    <p style="margin: 0; font-weight: 500;">Blockchain Integrity: 
                        <span class="status-valid">
                            VALID <i class="fas fa-check-circle"></i>
                        </span>
                    </p>
                    <p style="margin: 10px 0 0 0; font-size: 14px; color: #7f8c8d;">
                        <i class="far fa-clock"></i> Last Vote: Sep 8, 2025 3:48 PM
                    </p>
                </div>
            </div>

            <!-- Election Results Card -->
            <div class="dashboard-card">
                <h3><i class="fas fa-medal"></i> Election Results</h3>
                <table class="results-table">
                    <thead>
                        <tr>
                            <th>Candidate</th>
                            <th>Party</th>
                            <th>Votes</th>
                            <th>%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Jane Doe</td>
                            <td>Republican</td>
                            <td><strong>9</strong></td>
                            <td>52.94%</td>
                        </tr>
                        <tr>
                            <td>John Smith</td>
                            <td>Democrat</td>
                            <td><strong>4</strong></td>
                            <td>23.53%</td>
                        </tr>
                        <tr>
                            <td>Robert Johnson</td>
                            <td>Independent</td>
                            <td><strong>4</strong></td>
                            <td>23.53%</td>
                        </tr>
                    </tbody>
                </table>
                
                <div class="summary-box">
                    <strong>Total Votes:</strong> 17 |  
                    <strong>Leading Candidate:</strong> Jane Doe (9 votes)
                </div>

                <div class="chart-container">
                    <div class="chart-bar" style="height: 90%;">
                        <div class="chart-bar-value">9</div>
                        <div class="chart-bar-label">Jane Doe</div>
                    </div>
                    <div class="chart-bar" style="height: 40%;">
                        <div class="chart-bar-value">4</div>
                        <div class="chart-bar-label">John Smith</div>
                    </div>
                    <div class="chart-bar" style="height: 40%;">
                        <div class="chart-bar-value">4</div>
                        <div class="chart-bar-label">Robert Johnson</div>
                    </div>
                </div>
            </div>

            <!-- Recent Votes Card -->
            <div class="dashboard-card">
                <h3><i class="fas fa-history"></i> Recent Votes</h3>
                <div class="vote-item">
                    Voted for <strong>John Smith</strong>
                    <div class="vote-time">
                        <i class="far fa-clock"></i> Sep 8, 2025 3:48 PM
                    </div>
                    <div class="hash-preview" title="Vote Hash: 1786.8866/6170.6461/L...">
                        Hash: 1786.8866/6170.6461/L...
                    </div>
                </div>
                <div class="vote-item">
                    Voted for <strong>Robert Johnson</strong>
                    <div class="vote-time">
                        <i class="far fa-clock"></i> Sep 8, 2025 3:45 PM
                    </div>
                    <div class="hash-preview" title="Vote Hash: 2477.1110/6162.6711/L...">
                        Hash: 2477.1110/6162.6711/L...
                    </div>
                </div>
                <div class="vote-item">
                    Voted for <strong>John Smith</strong>
                    <div class="vote-time">
                        <i class="far fa-clock"></i> Sep 8, 2025 3:42 PM
                    </div>
                    <div class="hash-preview" title="Vote Hash: 1426.0466/6120.6791/L...">
                        Hash: 1426.0466/6120.6791/L...
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="toast" id="logout-toast">
        <i class="fas fa-check-circle"></i>
        <span>Logging out...</span>
    </div>

    <script>
        // Function to handle logout
        function handleLogout() {
            // Show toast notification
            const toast = document.getElementById('logout-toast');
            toast.classList.add('show');
            
            // Redirect to the correct home page after a brief delay
            setTimeout(() => {
                window.location.href = 'http://localhost/facechain/index.php';
            }, 1500);
        }
        
        // Add event listener to logout link
        document.getElementById('logout-link').addEventListener('click', function(e) {
            e.preventDefault();
            handleLogout();
        });
        
        // Auto-refresh every 60 seconds to show real-time updates
        setTimeout(() => {
            console.log('Page would refresh now in a real application');
        }, 60000);
    </script>
</body>
</html>