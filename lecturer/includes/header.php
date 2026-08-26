<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - Questa' : 'Questa - CITEC-HITM Question Bank'; ?></title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        /* ==========================================================
           GLOBAL RESET & BASE
           ========================================================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
        }

        a {
            text-decoration: none;
        }

        /* ==========================================================
           MAIN CONTENT WRAPPER
           ========================================================== */
        .main-content {
            margin-left: 260px;
            padding: 80px 32px 40px 32px;
            min-height: 100vh;
            width: calc(100% - 260px);
            background: #f8fafc;
        }

        /* ==========================================================
           TOP BAR / HEADER - STICKY
           ========================================================== */
        .top-bar {
            position: fixed;
            top: 0;
            left: 260px;
            right: 0;
            z-index: 999;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 32px;
            background: #ffffff;
            border-bottom: 1px solid #e9edf4;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 60px;
        }

        /* Hide on scroll down, show on scroll up */
        .top-bar.hidden {
            transform: translateY(-100%);
        }

        .top-bar.scrolled {
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        }

        .top-bar-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .top-bar-left .breadcrumb {
            font-size: 13px;
            color: #94a3b8;
        }

        .top-bar-left .breadcrumb span {
            color: #0f172a;
            font-weight: 600;
        }

        .top-bar-left h1 {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            margin: 0;
        }

        .top-bar-left h1 i {
            color: #2563eb;
            margin-right: 8px;
        }

        .top-bar-right {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .top-bar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 4px 14px 4px 4px;
            background: #f8fafc;
            border-radius: 30px;
            border: 1px solid #e9edf4;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .top-bar-user:hover {
            background: #f1f5f9;
        }

        .top-bar-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 700;
            font-size: 14px;
        }

        .top-bar-name {
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
        }

        .top-bar-role {
            font-size: 10px;
            color: #94a3b8;
            text-transform: uppercase;
            font-weight: 600;
        }

        .top-bar-notification {
            position: relative;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #f8fafc;
            border: 1px solid #e9edf4;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .top-bar-notification:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .top-bar-notification .badge-dot {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 8px;
            height: 8px;
            background: #dc2626;
            border-radius: 50%;
            border: 2px solid #ffffff;
        }

        /* ==========================================================
           RESPONSIVE
           ========================================================== */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 70px 16px 40px 16px;
                width: 100%;
            }

            .top-bar {
                left: 0;
                padding: 8px 16px;
                height: 56px;
            }

            .top-bar-left .breadcrumb {
                display: none;
            }

            .top-bar-left h1 {
                font-size: 16px;
            }

            .top-bar-right {
                gap: 10px;
            }

            .top-bar-user {
                padding: 3px 10px 3px 3px;
            }

            .top-bar-avatar {
                width: 26px;
                height: 26px;
                font-size: 11px;
            }

            .top-bar-name {
                font-size: 12px;
            }

            .top-bar-role {
                display: none;
            }

            .top-bar-notification {
                width: 32px;
                height: 32px;
            }
        }

        @media (max-width: 480px) {
            .top-bar-left h1 {
                font-size: 14px;
            }

            .top-bar-left h1 i {
                display: none;
            }

            .top-bar-user .top-bar-role {
                display: none;
            }
        }
    </style>

</head>
<body>