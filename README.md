## プロジェクト名
COACHTECH　確認テスト　新お問い合わせフォーム

## 概要
Laravel を用いて開発した、お問い合わせ管理および複数タグ（多対多リレーション）対応の新お問い合わせフォームアプリケーションです。
お問い合わせ種別（カテゴリー）の紐づけやタグ付け、データの登録・一覧表示・検索・削除などの基本操作（CRUD・機能テスト）に対応しています。

## ER図

```mermaid
erDiagram
    categories ||--o{ contacts : "1対多"
    contacts ||--o{ contact_tag : "1対多"
    tags ||--o{ contact_tag : "1対多"

    categories {
        bigint id PK
        string content 
        timestamp created_at
        timestamp updated_at
    }

    contacts {
        bigint id PK
        bigint category_id FK 
        string last_name 
        string first_name 
        tinyint gender 
        string email 
        string tel 
        string address 
        string building 
        text detail 
        timestamp created_at
        timestamp updated_at
    }

    tags {
        bigint id PK
        string name 
        timestamp created_at
        timestamp updated_at
    }

    contact_tag {
        bigint id PK
        bigint contact_id FK
        bigint tag_id FK
        timestamp created_at
        timestamp updated_at
    }

    users {
        bigint id PK
        string name
        string email
        timestamp email_verified_at
        string password
        string remember_token
        timestamp created_at
        timestamp updated_at
    }
```

## 環境構築手順
1 リポジトリをクローンします。

 ```bash
 git clone https://github.com/ikedahiroshi49-gif/contact-form-app.git
 cd contact-form-app
 ```

2 環境変数ファイルを作成し、DB接続情報などを設定します。

 ```bash
 .env ファイルを開き、データベース接続情報が以下と一致していることを確認します。

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

重要: DB_HOST は localhost や 127.0.0.1 ではなく、Dockerコンテナ名である mysql を指定します。
 ```

3 コンテナ起動・依存パッケージのインストールを行います。

 ```bash
 # Composerパッケージをインストール
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer install

 ```

 4 フロントエンドの依存パッケージをインストールし、アセットをビルドします。

```bash
# Sailを起動
./vendor/bin/sail up -d

# アプリケーションキーを生成
./vendor/bin/sail artisan key:generate

# NPM依存パッケージのインストール
> 重要: sail npm install を実行する前に、必ずSailコンテナが起動していることを確認してください。
sail npm install

# Tailwind CSSのインストール
sail npm install -D tailwindcss@^3.4.0 postcss autoprefixer
sail npm install alpinejs

# 設定ファイルの生成
sail npx tailwindcss init -p

# Tailwind CSSのテンプレートパス設定
tailwind.config.js を開き、以下のように設定します。
/** @type {import("tailwindcss").Config} */
export default {
  content: [
    "./resources/**/*.blade.php",
    "./resources/**/*.js",
    "./resources/**/*.vue",
  ],
  theme: {
    extend: {},
  },
  plugins: [],
}
 ```

6 データベースのマイグレーションおよびシーディングを実行します。

 ```bash
# データベースのマイグレーションおよびシーディングを実行します。
./vendor/bin/sail artisan migrate --seed
 ```

## 使用技術
- フレームワーク / 言語: Laravel (PHP) / HTML5 / CSS3 (Blade) / REST API (JSON)

- データベース: MySQL

- テスト: PHPUnit / Laravel Feature & Unit Test

- 開発環境・ツール: Docker / Laravel Sail / phpMyAdmin / Git / GitHub / Postman

## API エンドポイント一覧

| メソッド | エンドポイント | 概要 |
| GET | /api/v1/contacts | お問い合わせ一覧取得（検索・ページネーション対応） |
| GET | /api/v1/contacts/{id} | お問い合わせ詳細取得 |
| POST | /api/v1/contacts | お問い合わせ新規作成 |
| PUT | /api/v1/contacts/{id} | お問い合わせ更新・タグ同期 |
| DELETE | /api/v1/contacts/{id} | お問い合わせ削除 |

## 開発環境URL

- アプリケーション: http://localhost/

- phpMyAdmin: http://localhost:8080/

## 作成者
池田　悠