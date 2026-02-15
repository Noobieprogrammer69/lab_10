<?php
require_once 'connection.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_entry'])) {
        $title = $conn->real_escape_string($_POST['title']);
        $content = $conn->real_escape_string($_POST['content']);
        $entry_date = $conn->real_escape_string($_POST['entry_date']);
        
        $sql = "INSERT INTO journal_entries (title, content, entry_date) 
                VALUES ('$title', '$content', '$entry_date')";
        
        if ($conn->query($sql)) {
            $success = "Entry added successfully!";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
    
    if (isset($_POST['edit_entry'])) {
        $id = (int)$_POST['id'];
        $title = $conn->real_escape_string($_POST['title']);
        $content = $conn->real_escape_string($_POST['content']);
        $entry_date = $conn->real_escape_string($_POST['entry_date']);
        
        $sql = "UPDATE journal_entries 
                SET title='$title', content='$content', entry_date='$entry_date' 
                WHERE id=$id";
        
        if ($conn->query($sql)) {
            $success = "Entry updated successfully!";
        } else {
            $error = "Error: " . $conn->error;
        }
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $sql = "DELETE FROM journal_entries WHERE id=$id";
    
    if ($conn->query($sql)) {
        $success = "Entry deleted successfully!";
    } else {
        $error = "Error: " . $conn->error;
    }
}

$result = $conn->query("SELECT * FROM journal_entries ORDER BY entry_date DESC");
$entries = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Journal App</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .entry-card {
            transition: transform 0.2s;
            margin-bottom: 20px;
        }
        .entry-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .journal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
            border-radius: 0 0 50px 50px;
        }
    </style>
</head>
<body>
    <div class="journal-header text-center">
        <div class="container">
            <h1 class="display-4">📔 My Journal</h1>
            <p class="lead">Capture your thoughts, one entry at a time</p>
        </div>
    </div>

    <div class="container">
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card mb-5">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0">✏️ Write New Entry</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="title" class="form-label">Title</label>
                        <input type="text" class="form-control" id="title" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label for="content" class="form-label">Content</label>
                        <textarea class="form-control" id="content" name="content" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="entry_date" class="form-label">Date</label>
                        <input type="date" class="form-control" id="entry_date" name="entry_date" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <button type="submit" name="add_entry" class="btn btn-primary">Save Entry</button>
                </form>
            </div>
        </div>

        <h2 class="mb-4">📖 Your Journal Entries</h2>
        
        <?php if (empty($entries)): ?>
            <div class="alert alert-info text-center">
                No entries yet. Start writing your first journal entry!
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($entries as $entry): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card entry-card">
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($entry['title']); ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted">
                                    📅 <?php echo date('F j, Y', strtotime($entry['entry_date'])); ?>
                                </h6>
                                <p class="card-text">
                                    <?php echo nl2br(htmlspecialchars(substr($entry['content'], 0, 100))); ?>
                                    <?php if (strlen($entry['content']) > 100): ?>...<?php endif; ?>
                                </p>
                                <div class="btn-group" role="group">
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="editEntry(<?php echo $entry['id']; ?>, 
                                            '<?php echo htmlspecialchars($entry['title'], ENT_QUOTES); ?>', 
                                            '<?php echo htmlspecialchars($entry['content'], ENT_QUOTES); ?>', 
                                            '<?php echo $entry['entry_date']; ?>')">
                                        Edit
                                    </button>
                                    <a href="?delete=<?php echo $entry['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('Are you sure you want to delete this entry?')">
                                        Delete
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Entry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_title" class="form-label">Title</label>
                            <input type="text" class="form-control" id="edit_title" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_content" class="form-label">Content</label>
                            <textarea class="form-control" id="edit_content" name="content" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="edit_date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="edit_date" name="entry_date" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_entry" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function editEntry(id, title, content, date) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_content').value = content;
            document.getElementById('edit_date').value = date;
            
            var editModal = new bootstrap.Modal(document.getElementById('editModal'));
            editModal.show();
        }
    </script>
</body>
</html>