<?php
// Интерфейс Renderable
interface Renderable {
    public function render();
}

// Абстрактный класс MediaItem
abstract class MediaItem {
    public $title;
    public $year;

    public function __construct($title, $year) {
        $this->title = $title;
        $this->year  = (int)$year;
    }

    // каждый потомок обязан назвать свой тип ("Книга", "Журнал"...)
    abstract public function getType();

    // общая логика поиска: ищем подстроку в названии (без учёта регистра)
    public function matches($query) {
        return $query === ""
            || mb_stripos($this->title, $query) !== false;
    }

    // возраст издания — общий метод для всех потомков
    public function getAge() {
        return (int)date("Y") - $this->year;
    }
}

// Книга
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
        return "<div class='card-item'><b>📕 $t</b><br>"
             . "{$this->getType()} • $a • {$this->year} г.<br>"
             . "<small>Возраст издания: {$this->getAge()} лет</small></div>";
    }
}

// Журнал
class Magazine extends MediaItem implements Renderable {
    public $number;

    public function __construct($title, $year, $number) {
        parent::__construct($title, $year);
        $this->number = (int)$number;
    }

    public function getType() { return "Журнал"; }

    public function render() {
        $t = htmlspecialchars($this->title);
        return "<div class='card-item'><b>📰 $t</b><br>"
             . "{$this->getType()} • №{$this->number} • {$this->year} г.</div>";
    }
}

// Класс Library
class Library {
    private $items = [];
    private $file;

    public function __construct() {
        // Файл создаётся рядом с PHP-скриптом
        $this->file = __DIR__ . "/library.json";
    }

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
            if ($a["type"] === "book") {
                $this->items[] = new Book($a["title"], $a["year"], $a["author"]);
            } elseif ($a["type"] === "magazine") {
                $this->items[] = new Magazine($a["title"], $a["year"], $a["number"]);
            }
        }
    }


    private function itemToArray(MediaItem $item) {
        if ($item instanceof Book) {
            return ["type" => "book", "title" => $item->title,
                    "year" => $item->year, "author" => $item->author];
        }
        return ["type" => "magazine", "title" => $item->title,
                "year" => $item->year, "number" => $item->number];
    }
}

// Обработка формы
$lib = new Library();
$lib->load();

if (isset($_POST["title"], $_POST["year"], $_POST["kind"])) {
    $title = trim($_POST["title"]);
    $year  = (int)$_POST["year"];

    if ($title !== "" && $year > 1400 && $year <= (int)date("Y")) {
        if ($_POST["kind"] === "book") {
            $lib->add(new Book($title, $year, trim($_POST["author"] ?? "")));
        } else {
            $lib->add(new Magazine($title, $year, (int)($_POST["number"] ?? 0)));
        }
        $lib->save();
        header("Location: index.php");
        exit;
    }
}

$query = $_GET["q"] ?? "";
$found = $lib->search($query);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Библиотека</title>
  <style>
    body { font-family: sans-serif; max-width: 700px; margin: 30px auto; }
    .card-item { border: 1px solid #ccc; border-radius: 8px;
                 padding: 10px 14px; margin: 8px 0; }
    form { margin: 14px 0; padding: 12px; background: #eef2fb; border-radius: 8px; }
  </style>
</head>
<body>
  <h1>Электронная библиотека</h1>

  <form method="get">
    <input type="text" name="q" placeholder="Поиск по названию или автору..."
           value="<?= htmlspecialchars($query) ?>">
    <button>Найти</button>
  </form>

  <form method="post">
    <b>Добавить издание:</b><br>
    <select name="kind">
      <option value="book">Книга</option>
      <option value="magazine">Журнал</option>
    </select>
    <input type="text" name="title" placeholder="Название" required>
    <input type="number" name="year" placeholder="Год" required>
    <input type="text" name="author" placeholder="Автор (для книги)">
    <input type="number" name="number" placeholder="Номер (для журнала)">
    <button>Добавить</button>
  </form>

  <p>Найдено изданий: <b><?= count($found) ?></b>
     (всего в библиотеке: <?= $lib->count() ?>)</p>

  <?php foreach ($found as $item): ?>
    <?= $item->render() ?>
  <?php endforeach; ?>
</body>
</html>