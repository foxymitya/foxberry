# Участие в разработке Foxberry (Contributing Guide)

Спасибо за интерес к **Foxberry**! Мы рады любым баг-репортам, улучшениям ядра, новым темам и плагинам.

## Философия проекта

Прежде чем открывать Pull Request, пожалуйста, учитывайте ключевые принципы Foxberry:
1. **Zero dependencies:** чистый **PHP 8.0 – 8.4**, UTF-8, без Composer и без требования к MySQL/СУБД.
2. **Простота установки:** «залил файлы на хостинг → открыл `install.php` → работает».
3. **Безопасность по умолчанию:** экранирование вывода (`bz_e()`), CSRF-токены (`bz_csrf_field()` / `bz_csrf_verify()`), проверка прав RBAC (`bz_can()`), отсутствие `eval()`.
4. **Открытая лицензия:** весь код принимается под лицензией **GNU GPLv2 / GPL-2.0-or-later**.

---

## Куда направлять Pull Request

В репозитории `foxymitya/foxberry` три независимые ветки:
- **`main`** — ядро движка, админ-панель, REST API, установщик, документация и 2 базовые темы (`default`, `simple-modern`).
- **`themes`** — дополнительные темы оформления (см. [docs/THEMES.md](docs/THEMES.md)).
- **`plugins`** — официальные плагины (см. [docs/PLUGINS.md](docs/PLUGINS.md)).

---

## Как предложить изменение

1. Нажмите **Fork** в правом верхнем углу репозитория.
2. Клонируйте свой форк (или откройте его в **GitHub Codespaces** — среда с PHP 8.3 уже настроена в `.devcontainer/`):
   ```bash
   git clone https://github.com/<ВАШ_НИК>/foxberry.git
   cd foxberry
   php -S localhost:8080
   ```
3. Создайте отдельную ветку для вашей задачи (`git checkout -b fix/my-fix` или `feat/my-feature`).
4. Проверьте синтаксис PHP перед коммитом:
   ```bash
   find . -type f \( -name '*.php' -o -name '*.mdu' \) -exec php -l {} +
   ```
5. Откройте **Pull Request** в соответствующую ветку (`main`, `themes` или `plugins`) и кратко опишите суть изменений.

На каждом PR автоматически запускается GitHub Actions CI на **PHP 8.2, 8.3 и 8.4**.
