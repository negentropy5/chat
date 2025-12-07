const main = document.querySelector('main');

let isfetching = false;
async function func() {
    if(isfetching) return;
    isfetching = true;
    try {
        const response = await fetch('./?act=1');

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const jsons = await response.json();

        while (main.firstChild) main.removeChild(main.firstChild);

        jsons.forEach((json, index) => {
            const section = document.createElement('section');

            const a = document.createElement('a');
            a.href = `room/?room_id=${index + 1}`;
            a.textContent = `chat${index + 1}`;
            section.appendChild(a);
            main.appendChild(section);

            json.names.forEach(hdn => {
                const names = document.createElement('div');
                names.classList.add('names');
                names.style.color = hdn.color;
                names.textContent = hdn.hdn;
                section.appendChild(names);
            });

            const roms = document.createElement('div');
            roms.classList.add('roms');
            roms.textContent = `( ${json.enters} / 5 ) rom: ${json.roms || 0}`;
            section.appendChild(roms);
        });

    } catch (error) {
        console.error("Fetch または JSON パース中にエラー:", error);

        // UIにエラー表示を出すなどしてもよい
        main.textContent = "読み込み中にエラーが発生しました。";
    }
    finally {
        isfetching = false;
    }
}

setInterval(() => {
    func();
}, 5000);