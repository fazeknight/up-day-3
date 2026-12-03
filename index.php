<?php

interface Renderable {
    public function render();
}

abstract class MediaItem {
    public $title;
    public $year;
    public $isBorrowed = false;

    public function __construct($title, $year) {
        $this->title = $title;
        $this->year = (int)$year;
    }

    abstract public function getType();

    public function matches($query) {
        return $query === ""
            || mb_stripos($this->title, $query) !== false;
    }

    public function getAge() {
        return (int)date("Y") - $this->year;
    }

    public function toggleBorrow() {
        $this->isBorrowed = !$this->isBorrowed;
    }
}

class Book extends MediaItem implements Renderable {
    public $author;

    public function __construct($title, $year, $author) {
        parent::__construct($title, $year);
        $this->author = $author;
    }

    public function getType() {
        return "Книга";
    }

    public function matches($query) {
        return parent::matches($query)
            || mb_stripos($this->author, $query) !== false;
    }

    public function render() {
        $t = htmlspecialchars($this->title);
        $a = htmlspecialchars($this->author);
        $bg = $this->isBorrowed ? "background:#ddd;" : "";

        return "<div class='card-item' style='$bg'><b>📕 $t</b><br>"
             . "{$this->getType()} • $a • {$this->year} г.<br>"
             . "<small>Возраст издания: {$this->getAge()} лет</small><br>"
             . ($this->isBorrowed ? "На руках" : "") . "</div>";
    }
}

class Magazine extends MediaItem implements Renderable {
    public $number;

    public function __construct($title, $year, $number) {
        parent::__construct($title, $year);
        $this->number = (int)$number;
    }

    public function getType() {
        return "Журнал";
    }

    public function render() {
        $t = htmlspecialchars($this->title);
        $bg = $this->isBorrowed ? "background:#ddd;" : "";

        return "<div class='card-item' style='$bg'><b>📰 $t</b><br>"
             . "{$this->getType()} • №{$this->number} • {$this->year} г.<br>"
             . ($this->isBorrowed ? "На руках" : "") . "</div>";
    }
}

class Dvd extends MediaItem implements Renderable {
    public $duration;

    public function __construct($title, $year, $duration) {
        parent::__construct($title, $year);
        $this->duration = (int)$duration;
    }

    public function getType() {
        return "DVD";
    }

    public function render() {
        $t = htmlspecialchars($this->title);
        $bg = $this->isBorrowed ? "background:#ddd;" : "";

        return "<div class='card-item' style='$bg'><b>🎬 $t</b><br>"
             . "{$this->getType()} • {$this->year} г.<br>"
             . "Продолжительность: {$this->duration} мин.<br>"
             . ($this->isBorrowed ? "На руках" : "") . "</div>";
    }
}

class Library {
    private $items = [];
    private $file = "library.json";

    public function add(MediaItem $item) {
        $this->items[] = $item;
    }

    public function search($query) {
        $result = [];

        foreach ($this->items as $index => $item) {
            if ($item->matches(trim($query))) {
                $result[$index] = $item;
            }
        }

        return $result;
    }

    public function count() {
        return count($this->items);
    }

    public function getByIndex($i) {
        return $this->items[$i] ?? null;
    }

    public function stats() {
        $stats = ["books" => 0, "magazines" => 0, "dvds" => 0];

        foreach ($this->items as $item) {
            if ($item instanceof Book) {
                $stats["books"]++;
            } elseif ($item instanceof Magazine) {
                $stats["magazines"]++;
            } elseif ($item instanceof Dvd) {
                $stats["dvds"]++;
            }
        }

        return $stats;
    }

    public function sortByYear() {
        usort($this->items, function($a, $b) {
            return $a->year <=> $b->year;
        });
    }

    public function save() {
        $data = [];

        foreach ($this->items as $item) {
            $data[] = $this->itemToArray($item);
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
            if ($a["type"] === "book") {
                $item = new Book($a["title"], $a["year"], $a["author"]);
            } elseif ($a["type"] === "magazine") {
                $item = new Magazine($a["title"], $a["year"], $a["number"]);
            } elseif ($a["type"] === "dvd") {
                $item = new Dvd($a["title"], $a["year"], $a["duration"]);
            } else {
                continue;
            }

            $item->isBorrowed = $a["isBorrowed"] ?? false;
            $this->items[] = $item;
        }
    }

    private function itemToArray(MediaItem $item) {
        if ($item instanceof Book) {
            return [
                "type" => "book",
                "title" => $item->title,
                "year" => $item->year,
                "author" => $item->author,
                "isBorrowed" => $item->isBorrowed
            ];
        } elseif ($item instanceof Magazine) {
            return [
                "type" => "magazine",
                "title" => $item->title,
                "year" => $item->year,
                "number" => $item->number,
                "isBorrowed" => $item->isBorrowed
            ];
        }

        return [
            "type" => "dvd",
            "title" => $item->title,
            "year" => $item->year,
            "duration" => $item->duration,
            "isBorrowed" => $item->isBorrowed
        ];
    }
}

$lib = new Library();
$lib->load();

if (isset($_GET["borrow"])) {
    $item = $lib->getByIndex((int)$_GET["borrow"]);

    if ($item !== null) {
        $item->toggleBorrow();
        $lib->save();
    }

    header("Location: index.php");
    exit;
}

if (isset($_POST["title"], $_POST["year"], $_POST["kind"])) {
    $title = trim($_POST["title"]);
    $year = (int)$_POST["year"];

    if ($title !== "" && $year > 1400 && $year <= (int)date("Y")) {
        if ($_POST["kind"] === "book") {
            $lib->add(new Book($title, $year, trim($_POST["author"] ?? "")));
        } elseif ($_POST["kind"] === "magazine") {
            $lib->add(new Magazine($title, $year, (int)($_POST["number"] ?? 0)));
        } elseif ($_POST["kind"] === "dvd") {
            $lib->add(new Dvd($title, $year, (int)($_POST["duration"] ?? 0)));
        }

        $lib->save();
        header("Location: index.php");
        exit;
    }
}

$query = $_GET["q"] ?? "";

if (isset($_GET["sort"]) && $_GET["sort"] === "year") {
    $lib->sortByYear();
    $lib->save();
}

$found = $lib->search($query);
$stats = $lib->stats();

?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Библиотека</title>
    <style>
        body {
            font-family: sans-serif;
            max-width: 700px;
            margin: 30px auto;
        }

        .card-item {
            border: 1px solid #ccc;
            border-radius: 8px;
            padding: 10px 14px;
            margin: 8px 0;
        }

        form {
            margin: 14px 0;
            padding: 12px;
            background: #eef2fb;
            border-radius: 8px;
        }
    </style>
</head>
<body>

<h1>Электронная библиотека</h1>

<p>
    Книг: <?= $stats["books"] ?> |
    Журналов: <?= $stats["magazines"] ?> |
    DVD: <?= $stats["dvds"] ?>
</p>

<form method="get">
    <input type="text" name="q"
           placeholder="Поиск по названию или автору..."
           value="<?= htmlspecialchars($query) ?>">
    <button>Найти</button>
</form>

<form method="post">
    <b>Добавить издание:</b><br>

    <select name="kind">
        <option value="book">Книга</option>
        <option value="magazine">Журнал</option>
        <option value="dvd">DVD</option>
    </select>

    <input type="text" name="title" placeholder="Название" required>
    <input type="number" name="year" placeholder="Год" required>
    <input type="text" name="author" placeholder="Автор (для книги)">
    <input type="number" name="number" placeholder="Номер (для журнала)">
    <input type="number" name="duration" placeholder="Продолжительность DVD">

    <button>Добавить</button>
</form>

<p>
    Найдено изданий: <b><?= count($found) ?></b>
    (всего в библиотеке: <?= $lib->count() ?>)
</p>

<a href="?sort=year">Сортировать по году издания</a>

<?php foreach ($found as $i => $item): ?>
    <?= $item->render() ?>

    <a href="?borrow=<?= $i ?>">
        <?= $item->isBorrowed ? "Вернуть" : "Выдать" ?>
    </a>
<?php endforeach; ?>

</body>
</html>