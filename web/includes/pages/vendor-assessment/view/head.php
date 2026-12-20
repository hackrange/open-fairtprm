<?php /*
   vendor-assessment.php: Document head and the first half of the page styles. Included in place; runs in the page's
   scope.
*/ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title><?php echo htmlspecialchars($assessment['template_name']); ?> - Vendor Assessment</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="app/images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="app/fonts/roboto/roboto.css">
    <link rel="stylesheet" href="app/css/mobile-responsive.css">
    <link rel="stylesheet" href="app/css/interactive.css?v=3">
    <style>
        /* CSS variables from theme -- keeps colors consistent */
        :root {
            --primary-color: <?php echo $theme['header_color']; ?>;
            --button-color: <?php echo $theme['button_color']; ?>;
            --footer-color: <?php echo $theme['footer_color']; ?>;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Roboto', sans-serif;
            background: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        /* Top header bar with logo, assessment name and vendor info */
        .header {
            background: white;
            border-bottom: 3px solid var(--primary-color);
            padding: 20px;
            text-align: center;
        }
        .header-logo {
            margin-bottom: 12px;
        }
        .header-logo img {
            max-height: 50px;
            max-width: 280px;
            object-fit: contain;
        }
        .header h1 {
            font-size: 24px;
            color: #333;
            margin-bottom: 5px;
        }
        .header p {
            color: #666;
            font-size: 14px;
        }

        /* Footer */
        .assessment-footer {
            background: var(--footer-color);
            color: rgba(255,255,255,0.7);
            padding: 20px 30px;
            font-size: 13px;
            margin-top: 40px;
        }
        .assessment-footer-body {
            max-width: 900px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .assessment-footer-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .assessment-footer-brand img {
            max-height: 35px;
            object-fit: contain;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Progress bar -- lets vendors know how much torture remains */
        .progress-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .progress-header h3 {
            font-size: 14px;
            color: #666;
        }
        .progress-percentage {
            font-size: 18px;
            font-weight: 600;
            /* Color set dynamically via inline style based on progress */
        }
        .progress-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: #22c55e;
            border-radius: 4px;
            transition: width 0.3s ease;
        }

        /* Section navigation pills -- click to jump between sections */
        .section-nav {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .section-nav h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .section-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .section-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 13px;
            text-decoration: none;
            color: #666;
            background: #f3f4f6;
            transition: all 0.2s;
        }
        .section-item:hover {
            background: #e5e7eb;
            color: #333;
        }
        .section-item.active {
            background: var(--primary-color);
            color: white;
        }
        .section-item.complete {
            background: #dcfce7;
            color: #166534;
        }
        .section-item.complete.active {
            background: #166534;
            color: white;
        }
        .section-item .check {
            font-size: 12px;
        }

        /* The main form card where questions live */
        .form-card {
            background: white;
            border-radius: 10px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        .form-card h2 {
            font-size: 20px;
            color: #333;
            margin-bottom: 8px;
        }
        .form-card .section-desc {
            color: #666;
            font-size: 14px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e5e7eb;
        }

        /* Individual question styling */
        .question {
            margin-bottom: 25px;
            position: relative;
        }
        .question:last-child {
            margin-bottom: 0;
        }

        /* Green checkmark for answered questions */
        .question .input-wrapper {
            position: relative;
            display: block;
        }
        .question-check {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #22c55e;
            opacity: 0.5;
            pointer-events: none;
            display: none;
            z-index: 1;
            line-height: 1;
        }
        /* Size the checkmark to 40% of the input height */
        input[type="text"] + .question-check,
        input[type="email"] + .question-check,
        input[type="number"] + .question-check,
        input[type="date"] + .question-check,
        select + .question-check {
            font-size: calc(44px * 0.4); /* 44px is approx input height, 40% of that */
        }
        textarea + .question-check {
            top: 20px;
            transform: none;
            font-size: calc(100px * 0.4); /* textarea is taller */
        }
        .radio-group + .question-check,
        .checkbox-group + .question-check {
            top: 12px;
            transform: none;
            font-size: 16px;
        }
        .file-upload + .question-check {
            top: 50%;
            transform: translateY(-50%);
            font-size: calc(90px * 0.4);
        }
        .question.answered .question-check {
            display: block;
        }
        /* Error highlight for incomplete questions - only when NOT answered */
        .question.error:not(.answered) input:not([type="radio"]):not([type="checkbox"]),
        .question.error:not(.answered) textarea,
        .question.error:not(.answered) select {
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239,68,68,0.1);
        }
        .question.error:not(.answered) .radio-option:not(.selected),
        .question.error:not(.answered) .checkbox-option:not(.selected),
        .question.error:not(.answered) .button-group-option:not(.selected) {
            border-color: #ef4444;
            background: rgba(239,68,68,0.05);
        }
        .question.error:not(.answered) .question-label {
            color: #ef4444;
        }
        .question-label {
            display: block;
            font-weight: 500;
            color: #333;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .question-label .required {
            color: #ef4444;
            margin-left: 3px;
        }
        .question-help {
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
            font-style: italic;
        }
        .question-label-row { display: flex; align-items: flex-start; gap: 8px; }
        .question-label-row .question-label { flex: 1 1 auto; }
        .qhelp-btn {
            flex: 0 0 auto; width: 22px; height: 22px; border-radius: 50%;
            border: 1px solid #93c5fd; background: #eff6ff; color: #1d4ed8;
            font-size: 13px; font-weight: 700; line-height: 20px; padding: 0;
            cursor: pointer; margin-top: -1px;
        }
        .qhelp-btn:hover, .qhelp-btn[aria-expanded="true"] { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
        .qhelp-btn:focus-visible { outline: 2px solid #1d4ed8; outline-offset: 2px; }
        .qhelp-panel {
            font-style: normal; font-size: 13px; color: #1f2937; line-height: 1.5;
            background: #f0f7ff; border: 1px solid #bfdbfe; border-left: 4px solid #3b82f6;
            border-radius: 6px; padding: 10px 14px; margin: 0 0 10px 0;
        }
        .qhelp-panel p { margin: 0 0 6px 0; }
        .qhelp-panel p:last-child { margin-bottom: 0; }
        .qhelp-panel ul { margin: 2px 0 6px 18px; padding: 0; }
        .qhelp-panel .qhelp-lead { font-weight: 600; }

        /* Form inputs -- text, email, tel, number, date, textarea, select */
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="number"],
        input[type="date"],
        textarea,
        select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            font-family: inherit;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="tel"]:focus,
        input[type="number"]:focus,
        input[type="date"]:focus,
        textarea:focus,
        select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(255,101,67,0.1);
        }
        textarea {
            min-height: 100px;
            resize: vertical;
        }

        /* Radio and checkbox groups -- styled as clickable cards */
        .radio-group,
        .checkbox-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .radio-option,
        .checkbox-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .radio-option:hover,
        .checkbox-option:hover {
            background: #f9fafb;
            border-color: #d1d5db;
        }
        .radio-option.selected,
        .checkbox-option.selected {
            background: rgba(34,197,94,0.08);
            border-color: #22c55e;
        }
        .radio-option input,
        .checkbox-option input {
            margin: 0;
        }

        /* Button group -- horizontal pill buttons */
        .button-group-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            padding: 8px 0;
        }
