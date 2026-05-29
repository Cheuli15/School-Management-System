<?php
require_once '../includes/config.php';
requireRole('student');

$db = getDB();
$studentId = $_SESSION['user_id'];
$error = '';

$examId = $_GET['exam_id'] ?? '';

if (!$examId) {
    flashMessage('No exam selected', 'error');
    redirect('exams.php');
}

// Get exam details with questions
$stmt = $db->prepare("SELECT e.*, s.subject_name, c.class_name, u.first_name, u.last_name,
                      (SELECT COUNT(*) FROM cbt_questions WHERE exam_id = e.id) as question_count
                      FROM cbt_exams e 
                      JOIN subjects s ON e.subject_id = s.id 
                      JOIN classes c ON e.class_id = c.id 
                      JOIN users u ON e.teacher_id = u.id 
                      WHERE e.id = ? AND e.status = 'published'");
$stmt->execute([$examId]);
$exam = $stmt->fetch();

if (!$exam) {
    flashMessage('Exam not found or not available', 'error');
    redirect('exams.php');
}

// Check if student has valid enrollment
$stmt = $db->prepare("SELECT id FROM student_enrollments 
                      WHERE student_id = ? AND class_id = ? AND session_id = ? AND term_id = ? AND status = 'active'");
$stmt->execute([$studentId, $exam['class_id'], $exam['session_id'], $exam['term_id']]);
if (!$stmt->fetch()) {
    flashMessage('You are not enrolled in this class for the current session/term', 'error');
    redirect('exams.php');
}

// Check previous attempts
$stmt = $db->prepare("SELECT COUNT(*) as count FROM exam_attempts WHERE exam_id = ? AND student_id = ? AND status = 'completed'");
$stmt->execute([$examId, $studentId]);
$completedAttempts = $stmt->fetch()['count'];

if ($completedAttempts >= $exam['max_attempts']) {
    flashMessage('You have used all allowed attempts for this exam', 'error');
    redirect('exams.php');
}

// Check for in-progress attempt
$stmt = $db->prepare("SELECT * FROM exam_attempts WHERE exam_id = ? AND student_id = ? AND status = 'in_progress' ORDER BY start_time DESC LIMIT 1");
$stmt->execute([$examId, $studentId]);
$currentAttempt = $stmt->fetch();

// Get questions
$stmt = $db->prepare("SELECT * FROM cbt_questions WHERE exam_id = ? ORDER BY question_order, id");
$stmt->execute([$examId]);
$questions = $stmt->fetchAll();

if (empty($questions)) {
    flashMessage('This exam has no questions yet', 'error');
    redirect('exams.php');
}

// Shuffle if enabled
if ($exam['shuffle_questions']) {
    shuffle($questions);
}

// Create new attempt if none exists
if (!$currentAttempt) {
    $attemptNumber = $completedAttempts + 1;
    $stmt = $db->prepare("INSERT INTO exam_attempts (student_id, exam_id, attempt_number, start_time, status, ip_address) VALUES (?, ?, ?, NOW(), 'in_progress', ?)");
    $stmt->execute([$studentId, $examId, $attemptNumber, $_SERVER['REMOTE_ADDR'] ?? 'unknown']);
    $attemptId = $db->lastInsertId();
    
    $stmt = $db->prepare("SELECT * FROM exam_attempts WHERE id = ?");
    $stmt->execute([$attemptId]);
    $currentAttempt = $stmt->fetch();
}

$attemptId = $currentAttempt['id'];

// Calculate remaining time
$elapsed = time() - strtotime($currentAttempt['start_time']);
$durationSeconds = $exam['duration_minutes'] * 60;
$remainingSeconds = max(0, $durationSeconds - $elapsed);

// Handle form submission (save answer)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'save_answer') {
        $questionId = $_POST['question_id'] ?? '';
        $answer = sanitize($_POST['answer'] ?? '');
        
        // Check if already answered
        $stmt = $db->prepare("SELECT id FROM student_answers WHERE attempt_id = ? AND question_id = ?");
        $stmt->execute([$attemptId, $questionId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            $stmt = $db->prepare("UPDATE student_answers SET selected_answer = ?, answered_at = NOW() WHERE id = ?");
            $stmt->execute([$answer, $existing['id']]);
        } else {
            $stmt = $db->prepare("INSERT INTO student_answers (attempt_id, question_id, selected_answer, answered_at) VALUES (?, ?, ?, NOW())");
            $stmt->execute([$attemptId, $questionId, $answer]);
        }
        
        // Return JSON for AJAX
        if (isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            echo json_encode(['success' => true]);
            exit;
        }
    } elseif ($_POST['action'] === 'submit_exam') {
        // Calculate results
        $stmt = $db->prepare("SELECT q.*, sa.selected_answer FROM cbt_questions q LEFT JOIN student_answers sa ON q.id = sa.question_id AND sa.attempt_id = ? WHERE q.exam_id = ?");
        $stmt->execute([$attemptId, $examId]);
        $allQuestions = $stmt->fetchAll();
        
        $totalScore = 0;
        $totalMarks = 0;
        
        foreach ($allQuestions as $q) {
            $totalMarks += $q['marks'];
            $isCorrect = false;
            
            if ($q['question_type'] === 'multiple_choice' || $q['question_type'] === 'true_false') {
                $correctAnswer = strtoupper(trim($q['correct_answer']));
                $selectedAnswer = strtoupper(trim($q['selected_answer'] ?? ''));
                
                // Handle true/false where options are stored as A=True, B=False
                if ($q['question_type'] === 'true_false') {
                    $isCorrect = ($correctAnswer === $selectedAnswer);
                } else {
                    $isCorrect = ($correctAnswer === $selectedAnswer);
                }
            } else {
                $isCorrect = (strtolower(trim($q['selected_answer'] ?? '')) === strtolower(trim($q['correct_answer'])));
            }
            
            $marksObtained = $isCorrect ? $q['marks'] : 0;
            $totalScore += $marksObtained;
            
            // Update student answer
            $stmt = $db->prepare("UPDATE student_answers SET is_correct = ?, marks_obtained = ? WHERE attempt_id = ? AND question_id = ?");
            $stmt->execute([$isCorrect ? 1 : 0, $marksObtained, $attemptId, $q['id']]);
        }
        
        $percentage = $totalMarks > 0 ? round(($totalScore / $totalMarks) * 100, 2) : 0;
        $grade = calculateGrade($percentage);
        $passed = $percentage >= $exam['pass_mark'];
        
        $endTime = date('Y-m-d H:i:s');
        $timeTaken = time() - strtotime($currentAttempt['start_time']);
        
        // Update attempt
        $stmt = $db->prepare("UPDATE exam_attempts SET end_time = ?, time_taken_seconds = ?, total_score = ?, percentage = ?, grade = ?, status = 'completed' WHERE id = ?");
        $stmt->execute([$endTime, $timeTaken, $totalScore, $percentage, $grade, $attemptId]);
        
        // Save result
        $stmt = $db->prepare("INSERT INTO results (student_id, exam_id, subject_id, session_id, term_id, class_id, total_marks, obtained_marks, percentage, grade, status, published) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([$studentId, $examId, $exam['subject_id'], $exam['session_id'], $exam['term_id'], $exam['class_id'], $totalMarks, $totalScore, $percentage, $grade, $passed ? 'pass' : 'fail']);
        
        logActivity($studentId, 'Complete Exam', "Completed exam ID: $examId with score: $totalScore/$totalMarks ($percentage%)");
        
        if ($exam['show_result_immediately']) {
            flashMessage("Exam submitted! You scored $totalScore/$totalMarks ($percentage%) - Grade: $grade", $passed ? 'success' : 'warning');
        } else {
            flashMessage('Exam submitted! Results will be published soon.', 'success');
        }
        
        redirect('my-results.php');
    }
}

// Get saved answers
$stmt = $db->prepare("SELECT question_id, selected_answer FROM student_answers WHERE attempt_id = ?");
$stmt->execute([$attemptId]);
$savedAnswers = [];
foreach ($stmt->fetchAll() as $sa) {
    $savedAnswers[$sa['question_id']] = $sa['selected_answer'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Take Exam - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f1f5f9; }
        .exam-header-info {
            background: var(--white);
            border-radius: 12px;
            padding: 20px 25px;
            margin-bottom: 20px;
            box-shadow: var(--shadow-sm);
        }
        .option-item {
            transition: all 0.2s ease;
        }
        .option-item:hover {
            border-color: var(--primary-light);
            background: #f8fafc;
        }
        .option-item.selected {
            border-color: var(--primary);
            background: #eff6ff;
        }
        .option-item input[type="radio"] {
            accent-color: var(--primary);
        }
        .question-palette {
            position: sticky;
            top: 80px;
        }
        .palette-btn.answered {
            background: var(--success);
            color: var(--white);
            border-color: var(--success);
        }
        .palette-btn.current {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
        }
    </style>
</head>
<body>
    <div style="max-width: 1200px; margin: 0 auto; padding: 20px;">
        <!-- Exam Header -->
        <div class="exam-header-info">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                <div>
                    <h2 style="color: var(--dark); margin-bottom: 5px;"><?php echo sanitize($exam['exam_title']); ?></h2>
                    <p style="color: var(--gray); font-size: 0.9rem;">
                        <i class="fas fa-book"></i> <?php echo sanitize($exam['subject_name']); ?> 
                        <span style="margin: 0 10px;">|</span>
                        <i class="fas fa-chalkboard"></i> <?php echo sanitize($exam['class_name']); ?>
                        <span style="margin: 0 10px;">|</span>
                        <i class="fas fa-user"></i> <?php echo sanitize($exam['first_name'] . ' ' . $exam['last_name']); ?>
                    </p>
                </div>
                <div class="exam-timer" id="examTimer">
                    <i class="fas fa-clock"></i>
                    <span id="timerDisplay">--:--</span>
                </div>
            </div>
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr 280px; gap: 20px;">
            <!-- Questions -->
            <div>
                <form method="POST" id="examForm">
                    <input type="hidden" name="action" value="submit_exam">
                    
                    <?php foreach ($questions as $index => $q): ?>
                        <div class="question-card" id="question_<?php echo $index; ?>" style="display: <?php echo $index === 0 ? 'block' : 'none'; ?>;">
                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                                <div class="question-number"><?php echo $index + 1; ?></div>
                                <div style="flex: 1;">
                                    <div class="question-text"><?php echo nl2br(sanitize($q['question_text'])); ?></div>
                                    <div style="font-size: 0.8rem; color: var(--gray);"><?php echo $q['marks']; ?> mark(s)</div>
                                </div>
                            </div>
                            
                            <div class="options-list">
                                <?php if ($q['question_type'] === 'true_false'): ?>
                                    <label class="option-item <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'A') ? 'selected' : ''; ?>" onclick="selectOption('<?php echo $q['id']; ?>', 'A', this)">
                                        <input type="radio" name="q_<?php echo $q['id']; ?>" value="A" <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'A') ? 'checked' : ''; ?>>
                                        <span><strong>A.</strong> True</span>
                                    </label>
                                    <label class="option-item <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'B') ? 'selected' : ''; ?>" onclick="selectOption('<?php echo $q['id']; ?>', 'B', this)">
                                        <input type="radio" name="q_<?php echo $q['id']; ?>" value="B" <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'B') ? 'checked' : ''; ?>>
                                        <span><strong>B.</strong> False</span>
                                    </label>
                                <?php else: ?>
                                    <?php if ($q['option_a']): ?>
                                        <label class="option-item <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'A') ? 'selected' : ''; ?>" onclick="selectOption('<?php echo $q['id']; ?>', 'A', this)">
                                            <input type="radio" name="q_<?php echo $q['id']; ?>" value="A" <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'A') ? 'checked' : ''; ?>>
                                            <span><strong>A.</strong> <?php echo sanitize($q['option_a']); ?></span>
                                        </label>
                                    <?php endif; ?>
                                    <?php if ($q['option_b']): ?>
                                        <label class="option-item <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'B') ? 'selected' : ''; ?>" onclick="selectOption('<?php echo $q['id']; ?>', 'B', this)">
                                            <input type="radio" name="q_<?php echo $q['id']; ?>" value="B" <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'B') ? 'checked' : ''; ?>>
                                            <span><strong>B.</strong> <?php echo sanitize($q['option_b']); ?></span>
                                        </label>
                                    <?php endif; ?>
                                    <?php if ($q['option_c']): ?>
                                        <label class="option-item <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'C') ? 'selected' : ''; ?>" onclick="selectOption('<?php echo $q['id']; ?>', 'C', this)">
                                            <input type="radio" name="q_<?php echo $q['id']; ?>" value="C" <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'C') ? 'checked' : ''; ?>>
                                            <span><strong>C.</strong> <?php echo sanitize($q['option_c']); ?></span>
                                        </label>
                                    <?php endif; ?>
                                    <?php if ($q['option_d']): ?>
                                        <label class="option-item <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'D') ? 'selected' : ''; ?>" onclick="selectOption('<?php echo $q['id']; ?>', 'D', this)">
                                            <input type="radio" name="q_<?php echo $q['id']; ?>" value="D" <?php echo (isset($savedAnswers[$q['id']]) && $savedAnswers[$q['id']] === 'D') ? 'checked' : ''; ?>>
                                            <span><strong>D.</strong> <?php echo sanitize($q['option_d']); ?></span>
                                        </label>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="exam-nav">
                        <button type="button" class="btn btn-outline" style="color: var(--gray);" id="prevBtn" onclick="prevQuestion()" disabled><i class="fas fa-chevron-left"></i> Previous</button>
                        <button type="button" class="btn btn-primary" id="nextBtn" onclick="nextQuestion()">Next <i class="fas fa-chevron-right"></i></button>
                    </div>
                </form>
            </div>
            
            <!-- Sidebar -->
            <div class="question-palette" style="background: var(--white); border-radius: 12px; padding: 20px; box-shadow: var(--shadow-sm);">
                <h4 style="margin-bottom: 15px; color: var(--dark);"><i class="fas fa-th"></i> Question Palette</h4>
                <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px;">
                    <?php foreach ($questions as $index => $q): ?>
                        <button class="palette-btn <?php echo isset($savedAnswers[$q['id']]) ? 'answered' : ''; ?>" id="palette_<?php echo $index; ?>" onclick="showQuestion(<?php echo $index; ?>)">
                            <?php echo $index + 1; ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                
                <div style="font-size: 0.85rem; color: var(--gray); margin-bottom: 20px;">
                    <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                        <span style="width: 20px; height: 20px; background: var(--success); border-radius: 4px; display: inline-block;"></span>
                        Answered
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span style="width: 20px; height: 20px; background: var(--white); border: 2px solid #e2e8f0; border-radius: 4px; display: inline-block;"></span>
                        Not Answered
                    </div>
                </div>
                
                <div style="border-top: 1px solid #e2e8f0; padding-top: 15px;">
                    <div style="margin-bottom: 10px;"><strong><?php echo count($questions); ?></strong> Questions</div>
                    <div style="margin-bottom: 10px;"><strong><?php echo count($savedAnswers); ?></strong> Answered</div>
                    <div style="margin-bottom: 15px;"><strong><?php echo count($questions) - count($savedAnswers); ?></strong> Remaining</div>
                </div>
                
                <button type="button" class="btn btn-danger btn-block" onclick="confirmSubmit()"><i class="fas fa-check-circle"></i> Submit Exam</button>
            </div>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        const totalQuestions = <?php echo count($questions); ?>;
        const examId = <?php echo $examId; ?>;
        let currentQuestionIndex = 0;
        const savedAnswers = <?php echo json_encode($savedAnswers); ?>;
        
        // Timer
        const durationSeconds = <?php echo $remainingSeconds; ?>;
        const timer = new ExamTimer(durationSeconds, document.getElementById('timerDisplay'), function() {
            alert('Time is up! Your exam will be submitted automatically.');
            document.getElementById('examForm').submit();
        });
        timer.start();
        
        // Show question
        function showQuestion(index) {
            document.querySelectorAll('.question-card').forEach((q, i) => {
                q.style.display = i === index ? 'block' : 'none';
            });
            document.querySelectorAll('.palette-btn').forEach((btn, i) => {
                btn.classList.toggle('current', i === index);
            });
            currentQuestionIndex = index;
            updateNavButtons();
        }
        
        function updateNavButtons() {
            document.getElementById('prevBtn').disabled = currentQuestionIndex === 0;
            document.getElementById('prevBtn').style.opacity = currentQuestionIndex === 0 ? '0.5' : '1';
            document.getElementById('nextBtn').innerHTML = currentQuestionIndex === totalQuestions - 1 ? 
                'Submit Exam <i class="fas fa-check-circle"></i>' : 'Next <i class="fas fa-chevron-right"></i>';
        }
        
        function nextQuestion() {
            if (currentQuestionIndex < totalQuestions - 1) {
                showQuestion(currentQuestionIndex + 1);
            } else {
                confirmSubmit();
            }
        }
        
        function prevQuestion() {
            if (currentQuestionIndex > 0) {
                showQuestion(currentQuestionIndex - 1);
            }
        }
        
        function selectOption(questionId, option, element) {
            // Remove selected from siblings
            const card = element.closest('.question-card');
            card.querySelectorAll('.option-item').forEach(opt => opt.classList.remove('selected'));
            element.classList.add('selected');
            
            // Mark palette
            const paletteBtn = document.getElementById('palette_' + currentQuestionIndex);
            if (paletteBtn) paletteBtn.classList.add('answered');
            
            // Save via AJAX
            const formData = new FormData();
            formData.append('action', 'save_answer');
            formData.append('question_id', questionId);
            formData.append('answer', option);
            
            fetch(window.location.href, {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            });
        }
        
        function confirmSubmit() {
            const answered = document.querySelectorAll('.palette-btn.answered').length;
            const total = totalQuestions;
            
            if (answered < total) {
                if (!confirm(`You have answered ${answered} out of ${total} questions. Are you sure you want to submit?`)) {
                    return;
                }
            } else {
                if (!confirm('Are you sure you want to submit your exam?')) {
                    return;
                }
            }
            
            timer.stop();
            document.getElementById('examForm').submit();
        }
        
        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowRight') nextQuestion();
            if (e.key === 'ArrowLeft') prevQuestion();
        });
        
        // Initial state
        showQuestion(0);
        
        // Warn before leaving
        window.addEventListener('beforeunload', (e) => {
            e.preventDefault();
            e.returnValue = '';
        });
    </script>
</body>
</html>
