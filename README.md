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
 git clone git@github.com:ikedahiroshi49-gif/contact-form-app.git
 cd contact-form-app
 ```

2 環境変数ファイルを作成し、DB接続情報などを設定します。

 ```bash
 cp .env.example .env
 ```

3 コンテナ起動・依存パッケージのインストールを行います。

 ```bash
 docker compose up -d --build
 docker compose exec app composer install
 docker compose exec app php artisan key:generate
 ```

 4 フロントエンドの依存パッケージをインストールし、アセットをビルドします（使用している場合）。

```bash
docker compose exec app npm install
docker compose exec app npm run build
```

5 マイグレーションおよびシーディングを実行します。

```bash
 docker compose exec app php artisan migrate --seed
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