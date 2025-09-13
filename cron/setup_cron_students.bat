        @echo off
        :: Set your desired time interval in minutes here
        set INTERVAL=15

        :: Check for admin rights
        net session >nul 2>&1
        if %errorLevel% == 0 (
            echo Running with administrator privileges...
        ) else (
            echo Please run this script as Administrator!
            echo Right-click on this file and select "Run as administrator"
            pause
            exit /b 1
        )


        :: Delete existing task if it exists
        schtasks /delete /tn "check students" /f >nul 2>&1

        :: Create the task to run every X minutes with current user
            schtasks /create /tn "check students" /tr "C:\xampp\php\php.exe C:\xampp\htdocs\hostelms\cron\students.php" /sc minute /mo %INTERVAL% /ru "%USERNAME%" /rl HIGHEST

        if %errorLevel% == 0 (
            echo Task has been created successfully!
            echo The script will now run automatically every %INTERVAL% minutes.
            echo To stop the task, run: schtasks /delete /tn "check students"
        ) else (
            echo Failed to create the task. Error code: %errorLevel%
            echo Please make sure you have administrator rights.
        )

        pause 