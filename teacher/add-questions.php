<?php
require_once '../includes/config.php';
requireRole('teacher');

$db = getDB();
$teacherId = $_SESSION['user_id'];
$error = '';
$success = '';

$examId = $_GET['exam_id'] ?? '';

if (!$examId) {
    flashMessage('No exam selected', 'error');
    redirect('my-exams.php');
}

// Verify exam belongs to this teacher
$stmt = $db->prepare("SELECT * FROM cbt_exams WHERE id = ? AND teacher_id = ?");
$stmt->execute([$examId, $teacherId]);
$exam = $stmt->fetch();

if (!$exam) {
    flashMessage('Exam not found or access denied', 'error');
    redirect('my-exams.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_question':
                $questionText = sanitize($_POST['question_text'] ?? '');
                $type = $_POST['question_type'] ?? 'multiple_choice';
                $optA = sanitize($_POST['option_a'] ?? '');
                $optB = sanitize($_POST['option_b'] ?? '');
                $optC = sanitize($_POST['option_c'] ?? '');
                $optD = sanitize($_POST['option_d'] ?? '');
                $optE = sanitize($_POST['option_e'] ?? '');
                $correct = sanitize($_POST['correct_answer'] ?? '');
                $marks = floatval($_POST['marks'] ?? 1);
                $explanation = sanitize($_POST['explanation'] ?? '');
                
                if (empty($questionText) || empty($correct)) {
                    $error = 'Question text and correct answer are required';
                } else {
                    try {
                        $stmt = $db->prepare("INSERT INTO cbt_questions (exam_id, question_text, question_type, option_a, option_b, option_c, option_d, option_e, correct_answer, marks, explanation) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$examId, $questionText, $type, $optA, $optB, $optC, $optD, $optE, $correct, $marks, $explanation]);
                        
                        // Update total marks
                        $stmt = $db->prepare("SELECT SUM(marks) as total FROM cbt_questions WHERE exam_id = ?");
                        $stmt->execute([$examId]);
                        $total = $stmt->fetch()['total'] ?? 0;
                        $stmt = $db->prepare("UPDATE cbt_exams SET total_marks = ? WHERE id = ?");
                        $stmt->execute([$total, $examId]);
                        
                        $success = 'Question added successfully';
                    } catch (PDOException $e) {
                        $error = 'Failed to add question';
                    }
                }
                break;
                
            case 'delete_question':
                $qid = $_POST['question_id'] ?? '';
                try {
                    $stmt = $db->prepare("DELETE FROM cbt_questions WHERE id = ? AND exam_id = ?");
                    $stmt->execute([$qid, $examId]);
                    
                    // Recalculate total
                    $stmt = $db->prepare("SELECT SUM(marks) as total FROM cbt_questions WHERE exam_id = ?");
                    $stmt->execute([$examId]);
                    $total = $stmt->fetch()['total'] ?? 0;
                    $stmt = $db->prepare("UPDATE cbt_exams SET total_marks = ? WHERE id = ?");
                    $stmt->execute([$total, $examId]);
                    
                    $success = 'Question deleted';
                } catch (PDOException $e) {
                    $error = 'Failed to delete question';
                }
                break;
                
            case 'publish_exam':
                try {
                    $stmt = $db->prepare("UPDATE cbt_exams SET status = 'published' WHERE id = ?");
                    $stmt->execute([$examId]);
                    $success = 'Exam published successfully!';
                } catch (PDOException $e) {
                    $error = 'Failed to publish exam';
                }
                break;
        }
    }
}

$questions = $db->prepare("SELECT * FROM cbt_questions WHERE exam_id = ? ORDER BY id ASC");
$questions->execute([$examId]);
$questionList = $questions->fetchAll();

$totalMarks = array_sum(array_column($questionList, 'marks'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Questions - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .question-preview { background: #f8fafc; border-radius: 10px; padding: 20px; margin-bottom: 15px; border-left: 4px solid var(--primary); }
        .question-preview .q-text { font-weight: 600; font-size: 1.05rem; margin-bottom: 12px; }
        .question-preview .options { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .question-preview .option { padding: 8px 12px; background: white; border-radius: 6px; font-size: 0.9rem; }
        .question-preview .option.correct { background: #d1fae5; color: #065f46; font-weight: 600; }
        .question-preview .meta { display: flex; gap: 15px; margin-top: 12px; font-size: 0.8rem; color: var(--gray); }
    </style>
</head>
<body>
    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-school"></i> <?php echo SITE_NAME; ?></h2>
                <p>Teacher Portal</p>
            </div>
            <div class="sidebar-user">
                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=0f766e&color=fff" alt="Profile">
                <h4><?php echo sanitize($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?></h4>
                <span>Teacher</span>
            </div>
            <nav class="sidebar-menu">
                <a href="dashboard.php" class="menu-item"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                <a href="my-exams.php" class="menu-item"><i class="fas fa-file-alt"></i><span>My Exams</span></a>
                <a href="create-exam.php" class="menu-item"><i class="fas fa-plus-circle"></i><span>Create Exam</span></a>
                <a href="questions.php" class="menu-item active"><i class="fas fa-question-circle"></i><span>Question Bank</span></a>
                <a href="results.php" class="menu-item"><i class="fas fa-chart-bar"></i><span>Exam Results</span></a>
                <a href="assignments.php" class="menu-item"><i class="fas fa-tasks"></i><span>My Assignments</span></a>
                <a href="announcements.php" class="menu-item"><i class="fas fa-bullhorn"></i><span>Announcements</span></a>
                <a href="profile.php" class="menu-item"><i class="fas fa-user"></i><span>Profile</span></a>
                <div class="menu-divider"></div>
                <a href="../logout.php" class="menu-item" style="color: #ef4444;"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a>
            </nav>
        </aside>
        
        <main class="main-content">
            <header class="top-header">
                <div class="header-left">
                    <button class="toggle-sidebar"><i class="fas fa-bars"></i></button>
                    <div class="breadcrumb"><span>Home</span><i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i><span>Add Questions</span></div>
                </div>
                <div class="header-right">
                    <div class="header-user">
                        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($_SESSION['first_name'] . '+' . $_SESSION['last_name']); ?>&background=0f766e&color=fff" alt="Profile">
                        <span style="font-weight: 600;"><?php echo sanitize($_SESSION['first_name']); ?></span>
                    </div>
                </div>
            </header>
            
            <div class="page-content">
                <div class="page-header">
                    <div class="page-title">
                        <h2><?php echo sanitize($exam['exam_title']); ?></h2>
                        <p>Exam Code: <strong><?php echo sanitize($exam['exam_code']); ?></strong> | Status: <span class="status-badge status-<?php echo $exam['status']; ?>"><?php echo ucfirst($exam['status']); ?></span> | Total Questions: <strong><?php echo count($questionList); ?></strong> | Total Marks: <strong><?php echo $totalMarks; ?></strong></p>
                    </div>
                    <?php if ($exam['status'] === 'draft' && count($questionList) > 0): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="publish_exam">
                            <button type="submit" class="btn btn-success"><i class="fas fa-check-circle"></i> Publish Exam</button>
                        </form>
                    <?php endif; ?>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo sanitize($success); ?></div>
                <?php endif; ?>
                
                <div class="grid-2">
                    <!-- Add Question Form -->
                    <div class="card">
                        <div class="card-header"><h3 class="card-title"><i class="fas fa-plus" style="color: var(--primary); margin-right: 8px;"></i>Add New Question</h3></div>
                        <div class="card-body">
                            <form method="POST" data-validate>
                                <input type="hidden" name="action" value="add_question">
                                <div class="form-group">
                                    <label class="form-label required">Question Type</label>
                                    <select name="question_type" class="form-control" id="questionType">
                                        <option value="multiple_choice">Multiple Choice</option>
                                        <option value="true_false">True/False</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label required">Question Text</label>
                                    <textarea name="question_text" class="form-control" rows="3" placeholder="Enter the question..." required></textarea>
                                </div>
                                <div id="optionsContainer">
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label class="form-label">Option A</label>
                                            <input type="text" name="option_a" class="form-control" placeholder="Option A">
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Option B</label>
                                            <input type="text" name="option_b" class="form-control" placeholder="Option B">
                                        </div>
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group">
                                            <label class="form-label">Option C</label>
                                            <input type="text" name="option_c" class="form-control" placeholder="Option C">
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label">Option D</label>
                                            <input type="text" name="option_d" class="form-control" placeholder="Option D">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label required">Correct Answer</label>
                                    <select name="correct_answer" class="form-control" required id="correctAnswer">
                                        <option value="">Select correct answer</option>
                                        <option value="A">Option A</option>
                                        <option value="B">Option B</option>
                                        <option value="C">Option C</option>
                                        <option value="D">Option D</option>
                                    </select>
                                    <div class="form-hint">Select which option is correct</div>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Marks</label>
                                    <input type="number" name="marks" class="form-control" value="1" min="0.25" step="0.25">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Explanation (Optional)</label>
                                    <textarea name="explanation" class="form-control" rows="2" placeholder="Explain the correct answer..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Question</button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Questions List -->
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-list" style="color: var(--success); margin-right: 8px;"></i>Questions (<?php echo count($questionList); ?>)</h3>
                        </div>
                        <div class="card-body" style="max-height: 700px; overflow-y: auto;">
                            <?php foreach ($questionList as $index => $q): ?>
                                <div class="question-preview">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                        <div class="q-text"><?php echo ($index + 1) . ". " . nl2br(sanitize($q['question_text'])); ?></div>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_question">
                                            <input type="hidden" name="question_id" value="<?php echo $q['id']; ?>">
                                            <button type="submit" class="btn-icon btn-delete btn-confirm-delete" title="Delete"><i class="fas fa-trash" style="font-size: 0.8rem;"></i></button>
                                        </form>
                                    </div>
                                    <div class="options">
                                        <?php if ($q['option_a']): ?><div class="option <?php echo $q['correct_answer'] === 'A' ? 'correct' : ''; ?>">A. <?php echo sanitize($q['option_a']); ?></div><?php endif; ?>
                                        <?php if ($q['option_b']): ?><div class="option <?php echo $q['correct_answer'] === 'B' ? 'correct' : ''; ?>">B. <?php echo sanitize($q['option_b']); ?></div><?php endif; ?>
                                        <?php if ($q['option_c']): ?><div class="option <?php echo $q['correct_answer'] === 'C' ? 'correct' : ''; ?>">C. <?php echo sanitize($q['option_c']); ?></div><?php endif; ?>
                                        <?php if ($q['option_d']): ?><div class="option <?php echo $q['correct_answer'] === 'D' ? 'correct' : ''; ?>">D. <?php echo sanitize($q['option_d']); ?></div><?php endif; ?>
                                    </div>
                                    <div class="meta">
                                        <span><i class="fas fa-check-circle"></i> Correct: <strong><?php echo $q['correct_answer']; ?></strong></span>
                                        <span><i class="fas fa-star"></i> Marks: <strong><?php echo $q['marks']; ?></strong></span>
                                        <span><i class="fas fa-tag"></i> Type: <strong><?php echo ucfirst(str_replace('_', ' ', $q['question_type'])); ?></strong></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($questionList)): ?>
                                <div style="text-align: center; padding: 40px; color: var(--gray);">
                                    <i class="fas fa-question-circle" style="font-size: 3rem; margin-bottom: 15px;"></i>
                                    <p>No questions added yet. Use the form to add your first question.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        const questionType = document.getElementById('questionType');
        const optionsContainer = document.getElementById('optionsContainer');
        const correctAnswer = document.getElementById('correctAnswer');
        
        questionType.addEventListener('change', function() {
            if (this.value === 'true_false') {
                optionsContainer.style.display = 'none';
                correctAnswer.innerHTML = '<option value="">Select correct answer</option><option value="A">True</option><option value="B">False</option>';
            } else {
                optionsContainer.style.display = 'block';
                correctAnswer.innerHTML = '<option value="">Select correct answer</option><option value="A">Option A</option><option value="B">Option B</option><option value="C">Option C</option><option value="D">Option D</option>';
            }
        });
    </script>
</body>
</html>
