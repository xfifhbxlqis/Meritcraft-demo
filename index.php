<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MeritCraft | SK Londah</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #f4f7fb;
            color: #243247;
        }

        header {
            background-color: #173b68;
            color: white;
            padding: 20px 8%;
        }

        .container {
            text-align: center;
            padding: 100px 20px;
        }

        h1 {
            font-size: 42px;
            color: #173b68;
            margin-bottom: 15px;
        }

        p {
            font-size: 17px;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .button {
            display: inline-block;
            background-color: #173b68;
            color: white;
            padding: 14px 30px;
            border-radius: 8px;
            text-decoration: none;
        }

        .button:hover {
            background-color: #28558a;
        }
    </style>
</head>

<body>

    <header>
        <h2>MeritCraft | SK Londah</h2>
    </header>

    <div class="container">

        <h1>Welcome to MeritCraft</h1>

        <p>
            Cocurricular and Merit Tracking System
            <br>
            Sekolah Kebangsaan Londah
        </p>

        <a href="login.php" class="button">
            Get Started
        </a>

        <p>
            <?php
                echo "System is running successfully!";
            ?>
        </p>

    </div>

</body>
</html>
