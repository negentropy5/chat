-- 部屋を追加する場合
DROP TABLE IF EXISTS chat4;
CREATE TABLE chat4 (
  id INT NOT NULL AUTO_INCREMENT,
  hdn VARCHAR(15),
  color VARCHAR(15),
  mes VARCHAR(500),
  ip VARCHAR(45),
  created DATETIME DEFAULT NOW(),
  PRIMARY KEY (id)
);

DROP TABLE IF EXISTS online_users4;
CREATE TABLE online_users4 (
    ip VARCHAR(45) PRIMARY KEY,
    hdn VARCHAR(15),
    color VARCHAR(15),
    last_seen INT NOT NULL
);
INSERT INTO chat4 (hdn, color, mes, ip) VALUES ('Sys', '#EEEEEE', '部屋を作成しました', '1');