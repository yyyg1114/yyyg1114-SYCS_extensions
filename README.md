# SYCS_extentions

## 特徴
- yyyg1114/SYCS_suchgamer用の拡張機能です。

## インストール
```
1.yyyg1114/SYCS_suchgamerをcloneする。
2.このリポジトリのzipファイルをダウンロード・解凍したものを、~/SYCS_suchgamer\frontend\extensionsにコピー&ペースト
```

## 使い方

拡張ファイルを `frontend/extensions` に配置します。共有ファイルの
`plugin-page.php`、`personal-layout.php`、`personal.css`、`personal.js` も同じ場所に配置してください。
SYCS の拡張ストアから各機能を有効にします。

通知センター、コレクション、イベントカレンダーを開くと、
必要な個人プラグインテーブルが自動作成されます。
既存環境で手動で適用する場合は `migrations/004_personal_plugins.sql` を
SYCS のデータベースに適用してください。
既存のユーザー、お気に入り、スレッドのテーブルを使用します。

- 通知センターは受信 DM と自分の投稿への返信を各100件まで表示します。既読状態は通知センター内で管理し、一覧はページの再読み込みで更新します。
- コレクションは既存のお気に入りスレッドを個人フォルダに分類します。
- イベントカレンダーは個人の予定を登録します。リマインダーは画面を開いている間に表示します。日時は PHP のタイムゾーン設定に従います。
- テーマ拡張の配色は同じブラウザーの SYCS テーマ設定に反映します。文字サイズとレイアウトはこれらの拡張画面に適用します。

## ディレクトリ構成
```text
├── activity-dashboard/
├── meeting-notes/
└── README.md
```

## ライセンス
MIT License
