<?php

class Task {
    public $id;
    public $title;
    public $done = false;
    public $priority = "normal";
    public $createdAt;

    public function __construct($id, $title) {
        $this->id = $id;
        $this->title = $title;
        $this->createdAt = date("d.m.Y H:i");
    }

    public function toggle() {
        $this->done = !$this->done;
    }

    public function toArray() {
        return [
            "id" => $this->id,
            "title" => $this->title,
            "done" => $this->done,
            "priority" => $this->priority,
            "createdAt" => $this->createdAt,
        ];
    }

    public static function fromArray($a) {
        $task = new Task($a["id"], $a["title"]);
        $task->done = $a["done"];
        $task->priority = $a["priority"] ?? "normal";
        $task->createdAt = $a["createdAt"] ?? "";
        return $task;
    }
}

class TaskList {
    private $tasks = [];
    private $file = "tasks.json";

    public function add(Task $t) {
        $this->tasks[] = $t;
    }

    public function all() {
        return $this->tasks;
    }

    public function nextId() {
        $max = 0;
        foreach ($this->tasks as $t) {
            if ($t->id > $max) $max = $t->id;
        }
        return $max + 1;
    }

    public function find($id) {
        foreach ($this->tasks as $t) {
            if ($t->id === $id) return $t;
        }
        return null;
    }

    public function remove($id) {
        $this->tasks = array_values(array_filter(
            $this->tasks,
            fn($t) => $t->id !== $id
        ));
    }

    public function save() {
        $data = [];
        foreach ($this->tasks as $t) {
            $data[] = $t->toArray();
        }
        file_put_contents(
            $this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $this->tasks[] = Task::fromArray($a);
        }
    }

    public function countDone() {
        $count = 0;
        foreach ($this->tasks as $t) {
            if ($t->done) $count++;
        }
        return $count;
    }

    public function filter($mode) {
        return array_filter($this->tasks, function($t) use ($mode) {
            if ($mode === "active") return !$t->done;
            if ($mode === "done") return $t->done;
            return true;
        });
    }
}

$list = new TaskList();
$list->load();


if (isset($_POST["title"]) && trim($_POST["title"]) !== "") {
    $task = new Task($list->nextId(), trim($_POST["title"]));
    $task->priority = $_POST["priority"] ?? "normal";
    $list->add($task);
    $list->save();
    header("Location: index.php");
    exit;
}

if (isset($_GET["toggle"])) {
    $task = $list->find((int)$_GET["toggle"]);
    if ($task) {
        $task->toggle();
        $list->save();
    }
    header("Location: index.php");
    exit;
}


if (isset($_GET["delete"])) {
    $list->remove((int)$_GET["delete"]);
    $list->save();
    header("Location: index.php");
    exit;
}

$mode = $_GET["filter"] ?? "all";

$tasks = $list->filter($mode);

usort($tasks, function($a, $b) {
    if ($a->done !== $b->done) {
        return $a->done <=> $b->done;
    }

    if ($a->priority !== $b->priority) {
        return ($b->priority === "important") <=> ($a->priority === "important");
    }

    return 0;
});

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мой список задач</title>
    <style>
        body {
            font-family: sans-serif;
            max-width: 600px;
            margin: 30px auto;
        }

        .done {
            text-decoration: line-through;
            color: gray;
        }

        li {
            margin: 6px 0;
        }

        a {
            color: #047857;
            text-decoration: none;
            margin-left: 8px;
        }
    </style>
</head>
<body>

<h1>Мой список задач</h1>

<p>
    Всего задач: <?= count($list->all()) ?>,
    выполнено: <?= $list->countDone() ?>,
    осталось: <?= count($list->all()) - $list->countDone() ?>
</p>

<form method="post">
    <input type="text" name="title" placeholder="Новая задача..." required>

    <select name="priority">
        <option value="normal">Обычный</option>
        <option value="important">Важный</option>
    </select>

    <button type="submit">Добавить</button>
</form>

<p>
    <a href="?filter=all">Все</a>
    <a href="?filter=active">Активные</a>
    <a href="?filter=done">Выполненные</a>
</p>

<ul>
<?php foreach ($tasks as $t): ?>
    <li class="<?= $t->done ? "done" : "" ?>">
        <?= $t->priority === "important" ? "🔥 " : "" ?>
        <?= htmlspecialchars($t->title) ?>

        <div style="color: gray; font-size: 12px;">
            <?= htmlspecialchars($t->createdAt) ?>
        </div>

        <a href="?toggle=<?= $t->id ?>">✓</a>
        <a href="?delete=<?= $t->id ?>">✖</a>
    </li>
<?php endforeach; ?>
</ul>

<?php if (count($list->all()) === 0): ?>
    <p>Пока задач нет. Добавьте первую!</p>
<?php endif; ?>

</body>
</html>