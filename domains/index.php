<?php
class Task {
    public $id;
    public $title;
    public $done = false;   // по умолчанию задача не выполнена

    public function __construct($id, $title) {
        $this->id    = $id;
        $this->title = $title;
    }

    // Переключить статус "выполнено / не выполнено"
    public function toggle() {
        $this->done = !$this->done;
    }

    // Превратить объект в массив (нужно для сохранения в JSON)
    public function toArray() {
        return [
            "id"    => $this->id,
            "title" => $this->title,
            "done"  => $this->done,
        ];
    }

    // Восстановить объект из массива (статический метод-фабрика)
    public static function fromArray($a) {
        $task = new Task($a["id"], $a["title"]);
        $task->done = $a["done"];
        return $task;
    }
}

class TaskList {
    private $tasks = [];              // массив объектов Task
    private $file = "tasks.json"; // файл-хранилище (уникальный для базовой версии)

    public function add(Task $t) {
        $this->tasks[] = $t;
    }

    public function all() {
        return $this->tasks;
    }

    // ID для новой задачи: максимальный существующий + 1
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

    // Сохранение всех задач в JSON-файл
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

    // Загрузка задач из JSON-файла
    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $this->tasks[] = Task::fromArray($a);
        }
    }
}

$list = new TaskList();
$list->load();

// 1. Добавление задачи (форма отправлена методом POST)
if (isset($_POST["title"]) && trim($_POST["title"]) !== "") {
    $list->add(new Task($list->nextId(), trim($_POST["title"])));
    $list->save();
    header("Location: index.php");   // перезагрузка для POST-Redirect-GET
    exit;
}

// 2. Переключение статуса (ссылка ?toggle=ID)
if (isset($_GET["toggle"])) {
    $task = $list->find((int)$_GET["toggle"]);
    if ($task) {
        $task->toggle();
        $list->save();
    }
    header("Location: index.php");
    exit;
}

// 3. Удаление (ссылка ?delete=ID)
if (isset($_GET["delete"])) {
    $list->remove((int)$_GET["delete"]);
    $list->save();
    header("Location: index.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Мой список задач</title>
  <style>
    body { font-family: sans-serif; max-width: 600px; margin: 30px auto; }
    .done { text-decoration: line-through; color: gray; }
    li { margin: 6px 0; }
    a { color: #047857; text-decoration: none; margin-left: 8px; }
  </style>
</head>
<body>
  <h1>Мой список задач</h1>

<form method="post">
    <input type="text" name="title" placeholder="Новая задача..." required>
    <button type="submit">Добавить</button>
  </form>

  <ul>
  <?php foreach ($list->all() as $t): ?>
    <li class="<?= $t->done ? "done" : "" ?>">
      <?= htmlspecialchars($t->title) ?>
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