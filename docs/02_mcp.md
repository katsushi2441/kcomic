# Claude Code などの AI から使う（MCP）

## つなぐ

1. 合言葉を作ります: `php -r "echo bin2hex(random_bytes(24));"`
2. `kcomic_config.php` の `KCM_MCP_TOKEN` に書きます（24字以上。空か短いと、入口は閉じたままです）
3. つなぎます

```sh
claude mcp add --transport http kcomic "https://www.example.co.jp/manga/kcomic.php?p=mcp" --header "Authorization: Bearer 作った合言葉"
```

合言葉が間違いだと言われるときは、サーバーが Authorization を PHP に渡していないことがあります。付属の `.htaccess` に、渡すための行が入っています。

## 頼み方の例

- 「焼き菓子12個箱の4コマを作りたい。必要なことを、1つずつ質問して」
- 「この台本の直すところを、0にして。分からないことは聞いて」
- 「同じ商品で、別の困りごとの漫画を、もう1本下書きして」

## AI ができること

- `comic_rules` 台本の書き方の決まり、コマの役目、利用者に聞くこと
- `goods_list` 商品の事実と、だれのどんな困りごとか（読むだけ）
- `comic_list` `comic_get` `comic_new` `comic_draft` 漫画を読む・作る・台本を書く
- `text_check` せりふだけを点検する（保存しません）

## AI ができないこと

事実を直す、絵を入れる、承認する、画像を取り出す、消す、会社のことを変える。この命令は作っていません。承認済みの漫画の台本は直せますが、承認した画像は変わりません。
