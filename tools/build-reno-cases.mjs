// Renovation case studies (30 Dec 2026). ADDITIVE: writes only public/assets/img/work/reno/**, og/reno-*.jpg,
// the "reno/..." keys of resources/data/work-manifest.json, and the JPEG review pages in the client folder.
// Pictures are taken straight from the client's PDFs. A street sign, shop posters and names on framed jerseys are
// blurred, and the Architive logo is put on every picture and page (not on the small material swatches).
//
//   ASSET_DEPS=<folder that has node_modules/{mupdf,sharp}> node tools/build-reno-cases.mjs
import fs from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';
import { pathToFileURL } from 'node:url';

const ROOT = path.resolve(path.dirname(new URL(import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1')).replace(/%20/g, ' '), '..');
const SRC = path.resolve(ROOT, '../client data/changes 30 dec 2026/drive-download-20261230T104654Z-1-001');
const REVIEW = path.resolve(ROOT, '../client data/changes 30 dec 2026/case study pages with logo');
const deps = process.env.ASSET_DEPS;
if (!deps) throw new Error('Set ASSET_DEPS to a folder that has node_modules/mupdf and node_modules/sharp');
const mupdf = await import(pathToFileURL(path.join(deps, 'node_modules/mupdf/dist/mupdf.js')).href);
const sharp = createRequire(path.join(deps, 'x.js'))('sharp');

const OUT = path.join(ROOT, 'public/assets/img/work/reno');
const MANIFEST = path.join(ROOT, 'resources/data/work-manifest.json');
const LOGO = { dark: path.join(ROOT, 'public/assets/img/logo.png'), light: path.join(ROOT, 'public/assets/img/logo-light.png') };

// private details, in pixels of the original picture: "study:page-image" => [x, y, w, h]
const BLUR = {
    'gabled-facade:2-2': [[380, 205, 48, 22], [8, 304, 44, 72], [66, 314, 30, 40], [98, 310, 54, 72], [170, 312, 60, 68], [229, 305, 58, 74], [348, 306, 50, 42]],
    'gabled-facade:3-1': [[682, 872, 58, 24], [74, 976, 44, 62], [124, 972, 86, 76], [224, 974, 44, 74], [278, 974, 42, 76], [338, 986, 34, 40], [374, 986, 34, 34], [454, 984, 62, 68], [518, 976, 52, 60], [644, 982, 30, 40]],
    'recreation-lounge:2-1': [[56, 266, 54, 19], [145, 294, 52, 19], [213, 323, 49, 19], [277, 343, 43, 18]],
    'recreation-lounge:3-1': [[1062, 343, 62, 24], [1146, 358, 60, 26]],
};

// study => [output name, "page-image", kind]
const R = 'render', P = 'plan', H = 'photo', M = 'material';
const STUDIES = {
    'brick-garden': { pdf: 'Brick_Garden', items: [['hero', '1-1', R], ['plan-existing', '2-1', P], ['plan-proposed', '2-2', P], ['elevation', '3-1', P], ['materials', '3-2', M], ['garden-doors', '3-3', R]] },
    'connected-living': { pdf: 'Connected_Living', items: [['hero', '1-1', R], ['plan-existing', '2-1', P], ['living', '2-2', R], ['before-lounge', '2-3', H], ['before-doors', '2-4', H], ['before-kitchen', '3-1', H], ['materials', '3-2', M], ['kitchen', '3-3', R]] },
    'gabled-facade': { pdf: 'Gabled_Facade', items: [['hero', '1-1', R], ['plan-existing', '2-1', P], ['before-pavilion', '2-2', H], ['layout-3d', '2-3', R], ['before-street', '3-1', H], ['materials', '3-2', M], ['day-view', '3-3', R]] },
    'glazed-rear': { pdf: 'Glazed_Rear', items: [['hero', '1-1', R], ['plan-proposed', '2-1', P], ['before-side', '2-2', H], ['before-rear', '2-3', H], ['roof-view', '2-4', R], ['interior-morning', '3-1', R], ['materials', '3-2', M], ['interior', '3-3', R]] },
    'open-plan': { pdf: 'Open_Plan', items: [['hero', '1-1', R], ['kitchen', '2-1', R], ['plan', '2-2', P], ['before', '2-3', H], ['bedroom', '3-1', R], ['materials', '3-3', M]] },
    'recreation-lounge': { pdf: 'Recreation_Lounge', items: [['hero', '1-1', R], ['billiards', '2-1', R], ['plan', '2-2', P], ['plan-clearances', '2-3', P], ['fireplace-wall', '3-1', R], ['materials', '3-3', M]] },
    'stone-bathroom': { pdf: 'Stone_Bathroom', items: [['hero', '1-1', R], ['option-1', '2-1', R], ['option-1-plan', '2-2', P], ['option-2', '2-3', R], ['option-2-plan', '2-4', P], ['option-3', '2-5', R], ['option-3-plan', '2-6', P], ['before', '3-1', H], ['materials', '3-2', M], ['entrance-view', '3-3', R]] },
};

async function blurRects(buf, rects, sx = 1, sy = 1, dx = 0, dy = 0) {
    if (!rects?.length) return buf;
    const { width, height } = await sharp(buf).metadata();
    const layers = [];
    for (const [x, y, w, h] of rects) {
        const left = Math.max(0, Math.round(dx + x * sx)), top = Math.max(0, Math.round(dy + y * sy));
        const rw = Math.min(width - left, Math.max(4, Math.round(w * sx))), rh = Math.min(height - top, Math.max(4, Math.round(h * sy)));
        const soft = await sharp(buf).extract({ left, top, width: rw, height: rh }).blur(Math.max(3.5, rh / 7)).removeAlpha().raw().toBuffer();
        // soft edges, so a hidden spot blends in and does not read as a grey box
        const f = Math.max(2, Math.round(Math.min(rw, rh) * 0.18));
        const mask = await sharp(Buffer.from(`<svg width="${rw}" height="${rh}"><rect width="100%" height="100%" fill="#000"/><rect x="${f / 2}" y="${f / 2}" width="${rw - f}" height="${rh - f}" rx="${f}" fill="#fff"/></svg>`))
            .blur(Math.max(0.5, f / 3)).extractChannel(0).raw().toBuffer();
        const input = await sharp(soft, { raw: { width: rw, height: rh, channels: 3 } }).joinChannel(mask, { raw: { width: rw, height: rh, channels: 1 } }).png().toBuffer();
        layers.push({ input, left, top });
    }
    return sharp(buf).composite(layers).png().toBuffer();
}

/** Logo bottom-right: light or dark lettering to suit what is behind it, with a soft halo so it always reads. */
async function watermark(buf, share = 0.15, maxW = 230) {
    const { width, height } = await sharp(buf).metadata();
    const lw = Math.round(Math.min(maxW, Math.max(Math.min(96, width * 0.3), width * share)));
    const lh = Math.round(lw * 100 / 580);
    const m = Math.round(Math.max(8, width * 0.022));
    const left = width - lw - m, top = height - lh - m;
    const under = await sharp(buf).extract({ left, top, width: lw, height: lh }).removeAlpha().png().toBuffer();
    const { channels } = await sharp(under).stats();
    const lum = 0.2126 * channels[0].mean + 0.7152 * channels[1].mean + 0.0722 * channels[2].mean;
    const tone = lum < 150 ? 'light' : 'dark';
    const logo = await sharp(LOGO[tone]).resize(lw, lh, { fit: 'fill' }).ensureAlpha().png().toBuffer();
    // halo: the logo's own shape, blurred, in the opposite tone
    const pad = Math.round(lh * 0.6);
    const shape = await sharp(logo).extractChannel('alpha').raw().toBuffer({ resolveWithObject: true });   // taken out first: sharp would otherwise pad before extracting
    const alpha = await sharp(shape.data, { raw: { width: shape.info.width, height: shape.info.height, channels: 1 } })
        .extend({ top: pad, bottom: pad, left: pad, right: pad, background: '#000' }).blur(Math.max(1, lh / 5)).linear(tone === 'light' ? 0.75 : 0.9, 0)
        .toColourspace('b-w').raw().toBuffer({ resolveWithObject: true });
    if (alpha.info.channels !== 1) throw new Error('halo must be one channel');
    const halo = await sharp({ create: { width: alpha.info.width, height: alpha.info.height, channels: 3, background: tone === 'light' ? '#000' : '#fff' } })
        .joinChannel(alpha.data, { raw: { width: alpha.info.width, height: alpha.info.height, channels: 1 } }).png().toBuffer();
    const haloLeft = Math.max(0, left - pad), haloTop = Math.max(0, top - pad);
    const haloCut = await sharp(halo).extract({
        left: haloLeft - (left - pad), top: haloTop - (top - pad),
        width: Math.min(alpha.info.width, width - haloLeft), height: Math.min(alpha.info.height, height - haloTop),
    }).png().toBuffer();
    return sharp(buf).composite([{ input: haloCut, left: haloLeft, top: haloTop }, { input: logo, left, top }]).png().toBuffer();
}

/** Drawings get a clean white margin underneath for the logo, so it never sits on a line or a dimension. */
async function signDrawing(buf) {
    const { width, height } = await sharp(buf).metadata();
    const lw = Math.round(Math.min(220, Math.max(96, width * 0.17)));
    const strip = Math.round(lw * 100 / 580 * 2.3);
    const tall = await sharp(buf).extend({ bottom: strip, background: '#ffffff' }).png().toBuffer();
    const logo = await sharp(LOGO.dark).resize(lw).png().toBuffer();
    const lh = (await sharp(logo).metadata()).height;
    return sharp(tall).composite([{ input: logo, left: width - lw - Math.round(width * 0.025), top: height + Math.round((strip - lh) / 2) }]).png().toBuffer();
}

fs.mkdirSync(OUT, { recursive: true });
const manifest = JSON.parse(fs.readFileSync(MANIFEST, 'utf8'));
const files = fs.readdirSync(SRC).filter((f) => f.endsWith('.pdf'));

for (const [key, study] of Object.entries(STUDIES)) {
    const doc = mupdf.Document.openDocument(fs.readFileSync(path.join(SRC, files.find((f) => f.startsWith(study.pdf)))), 'application/pdf');
    const images = {}, placed = {};
    for (let i = 0; i < doc.countPages(); i++) {
        let n = 0;
        doc.loadPage(i).toStructuredText('preserve-images').walk({
            onImageBlock(bbox, _t, img) { n++; images[`${i + 1}-${n}`] = Buffer.from(img.toPixmap().asPNG()); placed[`${i + 1}-${n}`] = { page: i, bbox, w: img.getWidth(), h: img.getHeight() }; },
        });
    }

    fs.mkdirSync(path.join(OUT, key), { recursive: true });
    for (const [name, ref, kind] of study.items) {
        if (!images[ref]) throw new Error(`${key}: picture ${ref} not found`);
        let buf = await sharp(images[ref]).flatten({ background: '#ffffff' }).toColourspace('srgb').png().toBuffer();
        buf = await blurRects(buf, BLUR[`${key}:${ref}`]);
        buf = await sharp(buf).resize({ width: kind === M ? 900 : 1600, height: 1800, fit: 'inside', withoutEnlargement: true }).png().toBuffer();
        if (kind === P) buf = await signDrawing(buf);
        else if (kind !== M) buf = await watermark(buf);
        const q = kind === P ? 88 : 80;
        const full = await sharp(buf).webp({ quality: q, effort: 5 }).toFile(path.join(OUT, key, `${name}.webp`));
        const thumb = await sharp(buf).resize({ width: 800, withoutEnlargement: true }).webp({ quality: q - 2, effort: 5 }).toFile(path.join(OUT, key, `${name}-800.webp`));
        manifest[`reno/${key}/${name}`] = { w: full.width, h: full.height, tw: thumb.width, th: thumb.height };
        if (name === 'hero') {
            // cropped to social size from the unsigned picture, so the logo is not cut off
            const clean = await sharp(await blurRects(await sharp(images[ref]).png().toBuffer(), BLUR[`${key}:${ref}`])).resize(1200, 630, { fit: 'cover' }).png().toBuffer();
            await sharp(await watermark(clean, 0.19)).jpeg({ quality: 84, mozjpeg: true }).toFile(path.join(ROOT, `public/assets/img/og/reno-${key}.jpg`));
            // card picture for the lists: cropped to 4:3 first, then signed, so the logo is always whole
            const base = await blurRects(await sharp(images[ref]).png().toBuffer(), BLUR[`${key}:${ref}`]);
            const card = await watermark(await sharp(base).resize(1200, 900, { fit: 'cover', position: 'attention' }).png().toBuffer(), 0.17);
            const big = await sharp(card).webp({ quality: 80, effort: 5 }).toFile(path.join(OUT, key, 'card.webp'));
            const small = await sharp(card).resize({ width: 640 }).webp({ quality: 78, effort: 5 }).toFile(path.join(OUT, key, 'card-800.webp'));
            manifest[`reno/${key}/card`] = { w: big.width, h: big.height, tw: small.width, th: small.height };
        }
    }

    // the client's own pages, as JPEG, with the logo bottom-right on every page
    fs.mkdirSync(path.join(REVIEW, key), { recursive: true });
    for (let i = 0; i < doc.countPages(); i++) {
        const page = doc.loadPage(i), b = page.getBounds(), s = 2400 / (b[2] - b[0]);
        let buf = Buffer.from(page.toPixmap(mupdf.Matrix.scale(s, s), mupdf.ColorSpace.DeviceRGB, false, true).asPNG());
        for (const [ref, at] of Object.entries(placed)) {
            const rects = BLUR[`${key}:${ref}`];
            if (!rects || at.page !== i) continue;
            const [x0, y0, x1, y1] = at.bbox;
            buf = await blurRects(buf, rects, (x1 - x0) / at.w * s, (y1 - y0) / at.h * s, (x0 - b[0]) * s, (y0 - b[1]) * s);
        }
        buf = await watermark(buf, 0.11, 270);
        await sharp(buf).jpeg({ quality: 90, mozjpeg: true }).toFile(path.join(REVIEW, key, `page-${i + 1}.jpg`));
    }
    console.log('done', key);
}

fs.writeFileSync(MANIFEST, JSON.stringify(manifest, null, 1) + '\n');
