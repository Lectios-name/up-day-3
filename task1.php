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
        $this->year  = (int)$year;
    }

    abstract public function getType();

    public function toggleBorrow() {
        $this->isBorrowed = !$this->isBorrowed;
    }

    public function matches($query) {
        return $query === ""
            || mb_stripos($this->title, $query) !== false;
    }

    public function getAge() {
        return (int)date("Y") - $this->year;
    }
}

class Book extends MediaItem implements Renderable {
    public $author;

    public function __construct($title, $year, $author) {
        parent::__construct($title, $year);
        $this->author = $author;
    }

    public function getType() { return "Книга"; }

    public function matches($query) {
        return parent::matches($query)
            || mb_stripos($this->author, $query) !== false;
    }

    public function render() {
        $t = htmlspecialchars($this->title);
        $a = htmlspecialchars($this->author);
        $style = $this->isBorrowed ? " style='background:#ddd;'" : "";
        $mark  = $this->isBorrowed ? " <small>(на руках)</small>" : "";
        return "<div class='card-item'$style><b>📕 $t</b>$mark<br>"
             . "{$this->getType()} • $a • {$this->year} г.<br>"
             . "<small>Возраст издания: {$this->getAge()} лет</small></div>";
    }
}

class Magazine extends MediaItem implements Renderable {
    public $number;

    public function __construct($title, $year, $number) {
        parent::__construct($title, $year);
        $this->number = (int)$number;
    }

    public function getType() { return "Журнал"; }

    public function render() {
        $t = htmlspecialchars($this->title);
        $style = $this->isBorrowed ? " style='background:#ddd;'" : "";
        $mark  = $this->isBorrowed ? " <small>(на руках)</small>" : "";
        return "<div class='card-item'$style><b>📰 $t</b>$mark<br>"
             . "{$this->getType()} • №{$this->number} • {$this->year} г.</div>";
    }
}

class Dvd extends MediaItem implements Renderable {
    public $duration;

    public function __construct($title, $year, $duration) {
        parent::__construct($title, $year);
        $this->duration = (int)$duration;
    }

    public function getType() { return "DVD"; }

    public function render() {
        $t = htmlspecialchars($this->title);
        $style = $this->isBorrowed ? " style='background:#ddd;'" : "";
        $mark  = $this->isBorrowed ? " <small>(на руках)</small>" : "";
        return "<div class='card-item'$style><b>🎬 $t</b>$mark<br>"
             . "{$this->getType()} • {$this->duration} мин. • {$this->year} г.</div>";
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
        foreach ($this->items as $item) {
            if ($item->matches(trim($query))) $result[] = $item;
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
        $result = ["books" => 0, "magazines" => 0, "dvds" => 0];
        foreach ($this->items as $item) {
            if ($item instanceof Book) $result["books"]++;
            elseif ($item instanceof Magazine) $result["magazines"]++;
            elseif ($item instanceof Dvd) $result["dvds"]++;
        }
        return $result;
    }

    public function sortByYear() {
        usort($this->items, fn($a, $b) => $a->year <=> $b->year);
    }

    public function save() {
        $data = [];
        foreach ($this->items as $item) {
            $data[] = $this->itemToArray($item);
        }
        file_put_contents($this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $obj = null;
            if ($a["type"] === "book") {
                $obj = new Book($a["title"], $a["year"], $a["author"]);
            } elseif ($a["type"] === "magazine") {
                $obj = new Magazine($a["title"], $a["year"], $a["number"]);
            } elseif ($a["type"] === "dvd") {
                $obj = new Dvd($a["title"], $a["year"], $a["duration"]);
            }
            if ($obj) {
                $obj->isBorrowed = $a["isBorrowed"] ?? false;
                $this->items[] = $obj;
            }
        }
    }

    private function itemToArray(MediaItem $item) {
        $base = ["title" => $item->title,
                 "year"  => $item->year,
                 "isBorrowed" => $item->isBorrowed];

        if ($item instanceof Book) {
            return array_merge(["type" => "book", "author" => $item->author], $base);
        } elseif ($item instanceof Magazine) {
            return array_merge(["type" => "magazine", "number" => $item->number], $base);
        } elseif ($item instanceof Dvd) {
            return array_merge(["type" => "dvd", "duration" => $item->duration], $base);
        }
        return $base;
    }
}

$lib = new Library();
$lib->load();

if (isset($_POST["title"], $_POST["year"], $_POST["kind"])) {
    $title = trim($_POST["title"]);
    $year  = (int)$_POST["year"];

    if ($title !== "" && $year > 1400 && $year <= (int)date("Y")) {
        if ($_POST["kind"] === "book") {
            $lib->add(new Book($title, $year, trim($_POST["author"] ?? "")));
        } elseif ($_POST["kind"] === "magazine") {
            $lib->add(new Magazine($title, $year, (int)($_POST["number"] ?? 0)));
        } else {
            $lib->add(new Dvd($title, $year, (int)($_POST["duration"] ?? 0)));
        }
        $lib->save();
        header("Location: task1.php");
        exit;
    }
}

if (isset($_GET["borrow"])) {
    $idx  = (int)$_GET["borrow"];
    $item = $lib->getByIndex($idx);
    if ($item) {
        $item->toggleBorrow();
        $lib->save();
    }
    header("Location: task1.php");
    exit;
}

$query = $_GET["q"] ?? "";
$found = $lib->search($query);

if (isset($_GET["sort"]) && $_GET["sort"] === "year") {
    $lib->sortByYear();
    $found = $lib->search($query);
}

// Пункт 3: статистика
$stats = $lib->stats();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Библиотека (расширенная)</title>
  <style>
    body { font-family: sans-serif; max-width: 700px; margin: 30px auto; }
    .card-item { border: 1px solid #ccc; border-radius: 8px;
                 padding: 10px 14px; margin: 8px 0; }
    form { margin: 14px 0; padding: 12px; background: #eef2fb; border-radius: 8px; }
  </style>
</head>
<body>
  <h1>Электронная библиотека (расширенная)</h1>

  <p>Книг: <?= $stats["books"] ?>, журналов: <?= $stats["magazines"] ?>, DVD: <?= $stats["dvds"] ?></p>

  <p><a href="?sort=year">Сортировать по году</a></p>

  <form method="get">
    <input type="text" name="q" placeholder="Поиск..."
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
    <input type="number" name="duration" placeholder="Продолжительность (для DVD)">
    <button>Добавить</button>
  </form>

  <p>Найдено изданий: <b><?= count($found) ?></b>
     (всего в библиотеке: <?= $lib->count() ?>)</p>

  <?php foreach ($found as $i => $item): ?>
    <?= $item->render() ?>
    <a href="?borrow=<?= $i ?>">
        [<?= $item->isBorrowed ? "Вернуть" : "Выдать" ?>]
    </a>
  <?php endforeach; ?>
</body>
</html>