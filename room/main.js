const main = document.querySelector("main");
const send_form = document.querySelector(".send_form");
const hdn = document.querySelector(".hdn");
const in_hdn = document.querySelector(".in_hdn");
const in_color = document.querySelector(".in_color");
const mes = document.querySelector(".mes");
const rom = document.querySelector(".rom");
const participants = document.querySelector(".participants");
const user_names = document.querySelector(".user_names");
const send_btn = document.querySelector(".send_btn");
const enter_form = document.querySelector(".enter_form");
const room_id = document.querySelector(".room_id");

let last_id = 0; // 直近のレコードID
let NumberOfPeople; // 参加者制限

let isLocked = false; // 1秒以内の連投をさせない
let intervalId = null; // セットインターバル

// IPマスク
function maskIP(ip) {
    const parts = ip.split('.');
    if (parts.length === 4) {
        parts[2] = '*';
        return parts.join('.');
    }
    return ip;
}

// スマホ判定
function isMobile() {
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
}

// ユーザー集計
function user_element_f(json) {
    rom.textContent = json.user.filter(item => item.hdn === null).length;
    const names = json.user.filter(item => item.hdn !== null).map(item => [item.hdn, item.color]);
    NumberOfPeople = names.length;
    participants.textContent = NumberOfPeople;

    while (user_names.firstChild) user_names.removeChild(user_names.firstChild);
    names.forEach(name => {
        const span = document.createElement('span');
        span.textContent = name[0] + ' / ';
        span.style.color = name[1];
        user_names.append(span);
    });
}

// URLをリンクに変換
function convertUrlsToLinks(inputString) {
    return inputString.replace(/(https?:\/\/\S+)/g, '<a href="$1" target="_blank">$1</a>');
}

// 要素生成
function element_f(jsons) {
    let html = '';
    jsons.forEach(json => {
        if (isMobile()) {
            html += `<div>
            <span class="hdn_log" style="color:${json.color}">${json.hdn}</span>
            <span class="created">(${json.created})</span>
            <span class="ip">${maskIP(json.ip)}</span><br>
            <span class="mes_log">${convertUrlsToLinks(json.mes)}</span>
            </div>`;
        } else {
            html += `<div>
            <span class="hdn_log" style="color:${json.color}">${json.hdn}</span>
            <span class="arrow"><i class="fa-solid fa-angle-right"></i></span>
            <span class="mes_log">${convertUrlsToLinks(json.mes)}</span>
            <span class="created">(${json.created})</span>
            <span class="ip">${maskIP(json.ip)}</span>
            </div>`;
        }
    });
    // 親要素の中にHTMLを追加する(afterbeginは先頭に追加/beforendは末尾に追加)
    main.insertAdjacentHTML('afterbegin', html);

    // --- 70行制限 ---
    const maxLines = 70;
    while (main.children.length > maxLines) {
        main.removeChild(main.lastElementChild); // ← 古いのは一番下！
    }
}

let isIgnoreReload = false; // insertが走っている時はreloadを無効
// insert処理
async function insert() {
    isIgnoreReload = true; // ★insertがon!
    try {
        const response = await fetch(`../functions.php`, {
            method: 'post',
            body: new URLSearchParams({
                'insert': 'insert',
                'act': last_id,
                'hdn': in_hdn ? in_hdn.value : "",
                'mes': mes.value,
                'color': in_color ? in_color.value : "",
                'chat': 'chat' + room_id.value,
                'online_users': 'online_users' + room_id.value
            })
        });
        const json = await response.json();

        user_element_f(json);

        if(json.selects) { // ✅連投防止でif文をつけている
            last_id = json.selects[0]['id'];
            element_f(json.selects);
        }
    } catch (error) {
        console.error('[insert] 通信エラー:', error);
    } finally {
        isIgnoreReload = false; // insertが完了
        intervalId = setInterval(reload, 5000); // 5秒後に自動でreloadを再開
    }  
}

let isFetching = false; // reload処理(fetch完了後に次を呼ぶ)
// select処理
async function reload() {
    if (isFetching) return;
    isFetching = true; // reload中

    if(isIgnoreReload) return; // insert処理中(clearIntervalしているけど念のため)

    try {
        const response = await fetch(`../functions.php`, {
            method: 'post',
            body: new URLSearchParams({
                'select': 'select',
                'act': last_id,
                'hdn': in_hdn ? in_hdn.value : "",
                'color': in_color ? in_color.value : "",
                'chat': 'chat' + room_id.value,
                'online_users': 'online_users' + room_id.value
            })
        });
        const json = await response.json();

        user_element_f(json); // 参加者＆rom数を生成

        // ★json.selectsがtrue(nullではない) && insert処理が走っていなければ
        if(json.selects && !isIgnoreReload) {
            last_id = json.selects[0]['id']; // 直近のid
            element_f(json.selects); // logを生成
        }
    } catch (error) {
        console.error('[reload] 通信エラー:', error);
    } finally {
        isFetching = false; // reloadが完了
    }
}

// 初回ロード
reload();
intervalId = setInterval(reload, 5000);

// 送信フォーム
if (send_form) {
    send_form.addEventListener('submit', async e => {
        e.preventDefault();
        if (!in_hdn.value.trim() || !mes.value.trim()) return;
        if (isLocked) return;

        isLocked = true;
        send_btn.disabled = true;

        clearInterval(intervalId); // reloadを停止

        await insert(); // insert完了後に reload 再開
        mes.value = "";

        setTimeout(() => {
            isLocked = false;
            send_btn.disabled = false;
        }, 1500);
    });

    mes.focus();
}

// 入室制限
if (enter_form) {
    enter_form.addEventListener('submit', e => {
        if (NumberOfPeople > 4) {
            e.preventDefault();
            alert('満員です');
        }
    });
}

// 名前の保存
if (hdn) {
    const userName = localStorage.getItem('names');
    if (userName) hdn.value = userName;

    hdn.addEventListener('input', () => {
        localStorage.setItem('names', hdn.value);
    });
}