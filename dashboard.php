<?php 
include 'config.php'; 
date_default_timezone_set('Asia/Kolkata'); // Indian Standard Time
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Habit Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --bg-light: #f8f9fa;
            --text-dark: #2c3e50;
            --text-light: #fff;
            --success: #a8e6cf;
            --incomplete: #ffcccc;
            --zero: #e74c3c;
            --shadow: rgba(0,0,0,0.1);
        }

        body { font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); margin: 0; padding: 10px; color: var(--text-dark); min-height: 100vh; }
        .container { max-width: 1200px; width: 100%; margin: 0 auto; background: white; border-radius: 20px; box-shadow: 0 10px 30px var(--shadow); overflow: hidden; animation: fadeInUp 0.6s ease-out; }

        header { background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: white; padding: 16px 20px; text-align: center; }
        h1 { margin: 0; font-size: 24px; font-weight: 600; }
        header p { margin: 4px 0 0; font-size: 14px; opacity: 0.9; }

        .controls { padding: 12px; text-align: center; background: var(--bg-light); display: flex; justify-content: center; gap: 10px; flex-wrap: wrap; }
        select, button { padding: 9px 14px; font-size: 15px; border-radius: 10px; border: none; background: var(--primary); color: white; cursor: pointer; }
        button:hover { background: #5a6fd8; }

        .table-wrapper { overflow-x: auto; padding: 15px; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th, td { padding: 10px 8px; text-align: center; border: 1px solid #e0e0e0; font-size: 13px; }
        th { background: var(--primary); color: white; font-size: 12px; }
        .habit-name { text-align: left; font-weight: 500; display: flex; align-items: center; gap: 8px; font-size: 14px; }
        .completed { background: var(--success); font-weight: bold; }

        .zero-percent { background: var(--zero) !important; color: white !important; }
        .incomplete-percent { background: var(--incomplete) !important; color: #900; }

        .analysis { padding: 15px; background: var(--bg-light); text-align: center; }
        .chart { max-width: 100%; height: 300px; margin: 0 auto; }

        .summary { padding: 15px; display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; }
        .summary-item { background: white; padding: 14px; border-radius: 12px; box-shadow: 0 4px 12px var(--shadow); text-align: center; transition: transform 0.3s ease; }
        .summary-item:hover { transform: translateY(-4px); }
        .summary-item strong { display: block; font-size: 24px; color: var(--primary); margin-bottom: 4px; }
        .summary-item span { font-size: 14px; color: var(--text-dark); }

        .link { padding: 14px; text-align: center; background: #f1f3f5; font-size: 15px; }
        .link a { color: var(--primary); font-weight: 600; text-decoration: none; margin: 0 15px; }
        .link a:hover { color: #5a6fd8; }

        @media (max-width: 768px) {
            header { padding: 14px 16px; } h1 { font-size: 22px; }
            th, td { padding: 8px 6px; font-size: 12px; }
            .chart { height: 250px; }
        }
        @media (max-width: 480px) {
            .controls { flex-direction: column; gap: 8px; }
            .summary { grid-template-columns: 1fr 1fr; }
        }

        @keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body>
    <div class="container animate__animated animate__fadeInUp">
        <header class="animate__animated animate__fadeIn">
            <h1>Habit Dashboard</h1>
            <p>Track your consistency beautifully</p>
        </header>

        <div class="controls animate__animated animate__fadeIn" style="animation-delay: 0.2s;">
            <form method="GET">
                <select name="month">
                    <?php for ($m=1; $m<=12; $m++) echo "<option value='$m' " . ($m == ($_GET['month'] ?? date('m')) ? 'selected' : '') . ">" . date('F', mktime(0,0,0,$m)) . "</option>"; ?>
                </select>
                <select name="year">
                    <?php for ($y=2024; $y<=2030; $y++) echo "<option value='$y' " . ($y == ($_GET['year'] ?? date('Y')) ? 'selected' : '') . ">$y</option>"; ?>
                </select>
                <button type="submit">View</button>
            </form>
        </div>

        <div class="table-wrapper animate__animated animate__fadeIn" style="animation-delay: 0.4s;">
            <table>
                <tr>
                    <th>Habit</th>
                    <?php
                    $month = $_GET['month'] ?? date('m');
                    $year = $_GET['year'] ?? date('Y');
                    $days = cal_days_in_month(CAL_GREGORIAN, $month, $year);
                    $today_day = date('j');

                    for ($d=1; $d<=$days; $d++) {
                        $date_str = "$year-" . str_pad($month,2,'0',STR_PAD_LEFT) . "-" . str_pad($d,2,'0',STR_PAD_LEFT);
                        $day_name = date('D', strtotime($date_str));
                        echo "<th>$d<br><small>$day_name</small></th>";
                    }
                    ?>
                    <th>Streak</th>
                </tr>

                <?php
                $habits = $conn->query("SELECT * FROM habits ORDER BY id");
                $num_habits = $habits->num_rows;
                $total_completed = 0;
                $total_possible = $num_habits * $days;
                $habit_completions = [];

                $habits_list = []; // Store habits for chart later
                while ($habit = $habits->fetch_assoc()) {
                    $habits_list[] = $habit;
                    $habit_id = $habit['id'];
                    echo "<tr><td class='habit-name'><span>{$habit['emoji']}</span> {$habit['name']}</td>";

                    $longest_streak = 0;
                    $temp_streak = 0;
                    $completions = 0;
                    $completed_days = [];

                    for ($d=1; $d<=$days; $d++) {
                        $date = "$year-" . str_pad($month,2,'0',STR_PAD_LEFT) . "-" . str_pad($d,2,'0',STR_PAD_LEFT);
                        $log = $conn->query("SELECT completed FROM logs WHERE log_date='$date' AND habit_id=$habit_id")->fetch_assoc();
                        $completed = $log['completed'] ?? 0;

                        if ($completed) {
                            $total_completed++;
                            $completions++;
                            $temp_streak++;
                            if ($temp_streak > $longest_streak) $longest_streak = $temp_streak;
                            if ($d <= $today_day) $completed_days[] = $d;
                        } else {
                            $temp_streak = 0;
                        }

                        echo "<td class='" . ($completed ? 'completed' : '') . "'>" . ($completed ? '✓' : '') . "</td>";
                    }

                    // Current streak: count backward from today
                    $current_streak = 0;
                    for ($d = $today_day; $d >= 1; $d--) {
                        if (in_array($d, $completed_days)) {
                            $current_streak++;
                        } else {
                            break;
                        }
                    }

                    echo "<td><strong>$current_streak / $longest_streak</strong></td></tr>";
                    $habit_completions[] = $completions;
                }
                ?>

                <!-- Daily % Row with Red Highlights -->
                <tr class="progress-row">
                    <td>Daily %</td>
                    <?php
                    $best_day = 0; $worst_day = $num_habits; $best_d = 1; $worst_d = 1;
                    for ($d=1; $d<=$days; $d++) {
                        $date = "$year-" . str_pad($month,2,'0',STR_PAD_LEFT) . "-" . str_pad($d,2,'0',STR_PAD_LEFT);
                        $completed_day = $conn->query("SELECT COUNT(DISTINCT habit_id) as cnt FROM logs WHERE log_date='$date' AND completed=1")->fetch_assoc()['cnt'];
                        $percent = $num_habits ? min(100, round(($completed_day / $num_habits) * 100)) : 0; // Ensure <=100%

                        $cell_class = '';
                        if ($percent == 0) {
                            $cell_class = 'zero-percent';
                        } elseif ($percent > 0 && $percent < 100) {
                            $cell_class = 'incomplete-percent';
                        }

                        echo "<td class='$cell_class'>$percent%</td>";

                        if ($completed_day > $best_day) { $best_day = $completed_day; $best_d = $d; }
                        if ($completed_day < $worst_day) { $worst_day = $completed_day; $worst_d = $d; }
                    }
                    echo "<td></td></tr>";
                    ?>
            </table>
        </div>

        <div class="analysis animate__animated animate__fadeIn" style="animation-delay: 0.6s;">
            <div class="chart"><canvas id="habitChart"></canvas></div>
        </div>

        <div class="summary animate__animated animate__fadeIn" style="animation-delay: 0.8s;">
            <div class="summary-item">
                <strong><?php echo $num_habits; ?></strong>
                <span>Total Habits</span>
            </div>
            <div class="summary-item">
                <strong><?php echo $total_completed; ?></strong>
                <span>Completed</span>
            </div>
            <div class="summary-item">
                <strong><?php $overall = $total_possible ? round(($total_completed / $total_possible) * 100) : 0; echo $overall; ?>%</strong>
                <span>Monthly Progress</span>
            </div>
            <div class="summary-item">
                <strong>Day <?php echo $best_d; ?></strong>
                <span>Best Day (<?php echo $best_day; ?>)</span>
            </div>
            <div class="summary-item">
                <strong>Day <?php echo $worst_d; ?></strong>
                <span>Worst Day (<?php echo $worst_day; ?>)</span>
            </div>
        </div>

        <div class="link animate__animated animate__fadeIn" style="animation-delay: 1s;">
            <a href="habits.php">Manage Habits</a> | 
            <a href="daily_log.php">Daily Log</a>
        </div>
    </div>

    <script>
        const ctx = document.getElementById('habitChart').getContext('2d');
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [<?php foreach ($habits_list as $h) echo "'{$h['name']}',"; ?>],
                datasets: [{
                    label: 'Completions this month',
                    data: [<?php echo implode(',', $habit_completions); ?>],
                    backgroundColor: 'rgba(102, 126, 234, 0.8)',
                    borderColor: '#667eea',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true, max: <?php echo $days; ?> } }
            }
        });
    </script>
</body>
</html>