const WIDTH = 1200;
const MAX_HEIGHT = 3600;
const MAX_ROWS_PER_IMAGE = 23;
const MARGIN = 48;
const COLORS = { background: '#101722', surface: '#202b3a', line: '#3f556e', text: '#f8fafc', muted: '#b3c3d7', lime: '#b9ef48' };

function font(ctx, size, weight = 600) {
    ctx.font = `${weight} ${size}px Inter, Arial, sans-serif`;
}

function text(ctx, value, x, y, size = 24, color = COLORS.text, align = 'left', weight = 600) {
    font(ctx, size, weight);
    ctx.fillStyle = color;
    ctx.textAlign = align;
    ctx.fillText(String(value), x, y);
}

function box(ctx, x, y, width, height, fill, stroke = null, radius = 12) {
    ctx.beginPath();
    ctx.roundRect(x, y, width, height, radius);
    ctx.fillStyle = fill;
    ctx.fill();
    if (stroke) {
        ctx.strokeStyle = stroke;
        ctx.lineWidth = 2;
        ctx.stroke();
    }
}

// Wrap even unbroken/Unicode names without clipping or HTML interpretation.
function lines(ctx, value, width) {
    const segments = typeof Intl.Segmenter === 'function'
        ? [...new Intl.Segmenter(undefined, { granularity: 'grapheme' }).segment(String(value))].map(s => s.segment)
        : Array.from(String(value));
    const result = [];
    let current = '';
    for (const character of segments) {
        if (current && ctx.measureText(current + character).width > width) {
            const space = current.lastIndexOf(' ');
            if (space > current.length / 2) {
                result.push(current.slice(0, space));
                current = current.slice(space + 1) + character;
            } else {
                result.push(current);
                current = character;
            }
        } else {
            current += character;
        }
    }
    if (current) result.push(current.trimEnd());
    return result.length ? result : [''];
}

function crown(ctx, x, y, color) {
    ctx.save();
    ctx.strokeStyle = ctx.fillStyle = color;
    ctx.lineWidth = 4;
    ctx.lineJoin = 'round';
    ctx.beginPath();
    ctx.moveTo(x - 26, y + 10); ctx.lineTo(x - 18, y + 38);
    ctx.lineTo(x + 18, y + 38); ctx.lineTo(x + 26, y + 10);
    ctx.lineTo(x + 9, y + 21); ctx.lineTo(x, y);
    ctx.lineTo(x - 9, y + 21); ctx.closePath();
    ctx.globalAlpha = .14;
    ctx.fill();
    ctx.globalAlpha = 1;
    ctx.stroke();
    ctx.beginPath(); ctx.moveTo(x - 17, y + 46); ctx.lineTo(x + 17, y + 46); ctx.stroke();
    ctx.restore();
}

function drawHeader(ctx, snapshot, top, podiumTop, podiumBottom, pageIndex, pageCount) {
    box(ctx, 48, 38, 74, 74, COLORS.background, COLORS.lime, 18);
    text(ctx, 'pg', 84, 90, 44, COLORS.text, 'center', 800);
    text(ctx, 'pickle', 142, 79, 40, COLORS.text, 'left', 800);
    font(ctx, 40, 800);
    text(ctx, 'geng', 142 + ctx.measureText('pickle').width, 79, 40, COLORS.lime, 'left', 800);
    text(ctx, 'Play. Shuffle. Repeat.', 144, 109, 19, COLORS.muted);
    text(ctx, `${snapshot.players.length} PLAYERS`, 1152, 69, 20, COLORS.lime, 'right', 700);
    if (pageCount > 1) text(ctx, `IMAGE ${pageIndex + 1} OF ${pageCount}`, 1152, 102, 18, COLORS.muted, 'right');
    text(ctx, snapshot.scope === 'session' ? 'SESSION STANDINGS' : 'OPEN PLAY LEADERBOARD', 48, 159, 19, COLORS.muted, 'left', 700);
    text(ctx, 'THE GENG', 48, 230, 66, COLORS.text, 'left', 800);
    font(ctx, 66, 800);
    text(ctx, 'RANKINGS', 48 + ctx.measureText('THE GENG ').width, 230, 66, COLORS.lime, 'left', 800);
    font(ctx, 21);
    lines(ctx, snapshot.period, 1104).forEach((line, i) => text(ctx, line, 48, 270 + i * 28, 21, COLORS.muted));

    const podium = [
        { index: 1, x: 72, offset: 40, color: '#cbd5e1' },
        { index: 0, x: 435, offset: 0, color: '#eab308' },
        { index: 2, x: 798, offset: 65, color: '#cd7f32' },
    ];
    for (const place of podium) {
        const player = snapshot.players[place.index];
        if (!player) continue;
        const center = place.x + 165;
        const nameY = podiumTop + 78 + place.offset;
        top[place.index].forEach((line, i) => text(ctx, line, center, nameY + i * 28, 24, COLORS.text, 'center', 700));
        const metricsY = nameY + top[place.index].length * 28 + 12;
        text(ctx, `${player.wins} ${player.wins === 1 ? 'WIN' : 'WINS'} · ${player.win_percentage}%`, center, metricsY, 25, COLORS.lime, 'center', 700);
        text(ctx, `${player.games} games · ${player.losses} losses`, center, metricsY + 28, 18, COLORS.muted, 'center');
        text(ctx, `${player.win_points} win points · ${player.loss_points} loss points`, center, metricsY + 56, 17, COLORS.muted, 'center');
        if (player.scoring_tied) text(ctx, 'Equal scoring stats *', center, metricsY + 80, 15, COLORS.muted, 'center');
        const stepTop = podiumBottom - 205 + place.offset;
        box(ctx, place.x, stepTop, 330, podiumBottom - stepTop, COLORS.surface, COLORS.line, 2);
        ctx.fillStyle = place.color;
        ctx.fillRect(place.x, stepTop, 330, 12);
        text(ctx, player.rank, center, stepTop + (podiumBottom - stepTop) / 2 + 39, 94, place.color, 'center', 800);
        crown(ctx, center, podiumTop + place.offset, place.color);
    }
}

export async function renderRankingsImages(snapshot) {
    if (!snapshot.players.length) return [];
    await Promise.all([400, 600, 700, 800].map(weight => document.fonts.load(`${weight} 24px Inter`)));
    const measuring = document.createElement('canvas');
    const measure = measuring.getContext('2d');
    if (!measure) throw new Error('Canvas is unavailable.');
    font(measure, 24, 700);
    const top = snapshot.players.slice(0, 3).map(player => lines(measure, player.name, 316));
    font(measure, 21);
    const podiumTop = 300 + (lines(measure, snapshot.period, 1104).length - 1) * 28;
    const podiumBottom = podiumTop + Math.max(...top.map(name => name.length)) * 28 + 405;
    const tableTop = podiumBottom + 100;
    const rowsTop = tableTop + 54;
    font(measure, 24);
    const remaining = snapshot.players.slice(3).map(player => {
        const name = lines(measure, player.name, 350);
        return { player, name, height: Math.max(84, name.length * 29 + 44) + (player.scoring_tied ? 18 : 0) };
    });
    const pages = [[]];
    let used = rowsTop;
    for (const row of remaining) {
        if (pages.at(-1).length && (pages.at(-1).length >= MAX_ROWS_PER_IMAGE || used + row.height + 130 > MAX_HEIGHT)) {
            pages.push([]);
            used = rowsTop;
        }
        pages.at(-1).push(row);
        used += row.height;
    }

    const images = [];
    for (const [pageIndex, rows] of pages.entries()) {
        const height = rowsTop + rows.reduce((sum, row) => sum + row.height, 0) + 130;
        if (height > MAX_HEIGHT) throw new Error('A player name is too long to fit in this image.');
        const canvas = document.createElement('canvas');
        canvas.width = WIDTH;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        if (!ctx) throw new Error('Canvas is unavailable.');
        ctx.fillStyle = COLORS.background;
        ctx.fillRect(0, 0, WIDTH, height);
        drawHeader(ctx, snapshot, top, podiumTop, podiumBottom, pageIndex, pages.length);
        text(ctx, rows.length ? 'THE REST OF THE GENG' : 'THE PODIUM', 48, tableTop - 27, 26, COLORS.muted, 'left', 700);
        if (rows.length) {
            box(ctx, MARGIN, tableTop, WIDTH - 2 * MARGIN, 54, COLORS.surface, COLORS.line, 4);
            for (const [label, x, align] of [['Rank', 98, 'center'], ['Player', 176, 'left'], ['Games', 640, 'center'], ['Wins', 770, 'center'], ['Losses', 900, 'center'], ['Win %', 1050, 'center']]) {
                text(ctx, label, x, tableTop + 35, 22, COLORS.lime, align, 700);
            }
        }
        let y = rowsTop;
        for (const { player, name, height: rowHeight } of rows) {
            ctx.fillStyle = player.rank % 2 ? '#172332' : '#131e2b';
            ctx.fillRect(MARGIN, y, WIDTH - 2 * MARGIN, rowHeight);
            text(ctx, player.rank, 98, y + 40, 30, COLORS.text, 'center', 800);
            name.forEach((line, i) => text(ctx, line, 176, y + 37 + i * 29, 24));
            text(ctx, `${player.win_points} win points · ${player.loss_points} loss points`, 176, y + 37 + name.length * 29 - 6, 17, COLORS.muted);
            if (player.scoring_tied) text(ctx, 'Equal scoring stats *', 176, y + 37 + name.length * 29 + 14, 15, COLORS.muted);
            for (const [value, x] of [[player.games, 640], [player.wins, 770], [player.losses, 900], [`${player.win_percentage}%`, 1050]]) {
                text(ctx, value, x, y + 40, 26, COLORS.text, 'center', 700);
            }
            ctx.fillStyle = COLORS.line;
            ctx.fillRect(MARGIN, y + rowHeight - 1, WIDTH - 2 * MARGIN, 1);
            y += rowHeight;
        }
        text(ctx, 'Completed games only. Skill stars never affect rank.', 48, height - 83, 18, COLORS.muted);
        text(ctx, '* Equal scoring stats; player record order breaks exact ties.', 48, height - 53, 16, COLORS.muted, 'left', 400);
        text(ctx, `Generated ${snapshot.generated_at}`, 48, height - 23, 16, COLORS.muted, 'left', 400);
        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
        if (!blob) throw new Error('Could not create the image.');
        images.push({ blob, filename: `${snapshot.filename || 'Pickle_Geng_Rankings'}${pages.length > 1 ? `_${pageIndex + 1}_of_${pages.length}` : ''}.png` });
        canvas.width = canvas.height = 1;
    }
    return images;
}
