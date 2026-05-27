<?php
if (!function_exists('renderAudioCoverSharedScript')) {
    function renderAudioCoverSharedScript(): string
    {
        return <<<'HTML'
<script>
window.AudioCoverShared = window.AudioCoverShared || (function() {
    var objectUrlMap = {};
    var requestPromiseMap = {};

    function extractAudioCover(src) {
        var cleanSrc = String(src || '').trim();
        if (!cleanSrc) return Promise.resolve('');
        if (objectUrlMap[cleanSrc]) return Promise.resolve(objectUrlMap[cleanSrc]);
        if (requestPromiseMap[cleanSrc]) return requestPromiseMap[cleanSrc];

        var task = fetch(cleanSrc, { headers: { 'Range': 'bytes=0-2097151' } }).then(function(r) {
            if (!r.ok) return null;
            return r.arrayBuffer();
        }).then(function(buf) {
            if (!buf) return '';
            var u8 = new Uint8Array(buf);
            if (u8.length < 10) return '';
            var td = typeof TextDecoder !== 'undefined' ? new TextDecoder('utf-8') : null;
            var readU32 = function(pos) {
                if (pos + 4 > u8.length) return 0;
                return (u8[pos] * 16777216) + (u8[pos + 1] << 16) + (u8[pos + 2] << 8) + u8[pos + 3];
            };
            var readU32le = function(pos) {
                if (pos + 4 > u8.length) return 0;
                return u8[pos] | (u8[pos + 1] << 8) | (u8[pos + 2] << 16) | (u8[pos + 3] << 24);
            };
            var readStr = function(pos, len) {
                var out = '';
                var end = Math.min(u8.length, pos + len);
                for (var i = pos; i < end; i++) out += String.fromCharCode(u8[i]);
                return out;
            };
            var detectImageMime = function(bytes, fallback) {
                if (bytes && bytes.length >= 4) {
                    if (bytes[0] === 0x89 && bytes[1] === 0x50 && bytes[2] === 0x4e && bytes[3] === 0x47) return 'image/png';
                    if (bytes[0] === 0xff && bytes[1] === 0xd8) return 'image/jpeg';
                    if (bytes[0] === 0x47 && bytes[1] === 0x49 && bytes[2] === 0x46) return 'image/gif';
                    if (bytes[0] === 0x52 && bytes[1] === 0x49 && bytes[2] === 0x46 && bytes[3] === 0x46 && bytes.length >= 12 && bytes[8] === 0x57 && bytes[9] === 0x45 && bytes[10] === 0x42 && bytes[11] === 0x50) return 'image/webp';
                }
                return fallback || '';
            };
            var makeBlobUrl = function(bytes, mime) {
                try {
                    var url = URL.createObjectURL(new Blob([bytes], { type: mime || 'image/jpeg' }));
                    objectUrlMap[cleanSrc] = url;
                    return url;
                } catch (e) {
                    return '';
                }
            };
            var findFlacSig = function(start) {
                var lim = Math.min(u8.length - 4, Math.max(0, start) + 8192);
                for (var i = Math.max(0, start); i <= lim; i++) {
                    if (u8[i] === 0x66 && u8[i + 1] === 0x4c && u8[i + 2] === 0x61 && u8[i + 3] === 0x43) return i;
                }
                return -1;
            };
            var parseFlacPicture = function(sigOff) {
                var off = sigOff + 4;
                while (off + 4 <= u8.length) {
                    var head = u8[off];
                    var isLast = (head & 0x80) !== 0;
                    var type = head & 0x7f;
                    var size = (u8[off + 1] << 16) | (u8[off + 2] << 8) | u8[off + 3];
                    var dataStart = off + 4;
                    var dataEnd = dataStart + size;
                    if (dataEnd > u8.length) break;
                    if (type === 6) {
                        var p = dataStart;
                        p += 4;
                        var mimeLen = readU32(p);
                        p += 4;
                        var mime = readStr(p, mimeLen);
                        p += mimeLen;
                        var descLen = readU32(p);
                        p += 4;
                        p += descLen;
                        p += 16;
                        var imgLen = readU32(p);
                        p += 4;
                        if (p + imgLen > dataEnd) return '';
                        var imgBytes = u8.slice(p, p + imgLen);
                        if (!imgBytes.length) return '';
                        if (!mime) mime = detectImageMime(imgBytes, 'image/jpeg');
                        return makeBlobUrl(imgBytes, mime);
                    }
                    off = dataEnd;
                    if (isLast) break;
                }
                return '';
            };
            var readStrFromBytes = function(arr) {
                var s = '';
                for (var i = 0; i < arr.length; i++) s += String.fromCharCode(arr[i]);
                return s;
            };
            var parseOggPicture = function() {
                var off = 0;
                var packets = [];
                var cur = [];
                while (off + 27 <= u8.length && packets.length < 3) {
                    if (u8[off] !== 0x4f || u8[off + 1] !== 0x67 || u8[off + 2] !== 0x67 || u8[off + 3] !== 0x53) break;
                    var segCnt = u8[off + 26];
                    var segTableOff = off + 27;
                    var dataOff = segTableOff + segCnt;
                    if (dataOff > u8.length) break;
                    var p = dataOff;
                    for (var i = 0; i < segCnt; i++) {
                        var segLen = u8[segTableOff + i];
                        if (p + segLen > u8.length) return '';
                        for (var j = 0; j < segLen; j++) cur.push(u8[p + j]);
                        p += segLen;
                        if (segLen < 255) {
                            packets.push(new Uint8Array(cur));
                            cur = [];
                            if (packets.length >= 3) break;
                        }
                    }
                    off = p;
                }
                if (packets.length < 2) return '';
                var pkt = packets[1];
                var p0 = 0;
                var isOpus = pkt.length >= 8 && String.fromCharCode(pkt[0], pkt[1], pkt[2], pkt[3], pkt[4], pkt[5], pkt[6], pkt[7]) === 'OpusTags';
                var isVorbis = pkt.length >= 7 && pkt[0] === 0x03 && String.fromCharCode(pkt[1], pkt[2], pkt[3], pkt[4], pkt[5], pkt[6]) === 'vorbis';
                if (isOpus) p0 = 8; else if (isVorbis) p0 = 7; else return '';
                if (p0 + 4 > pkt.length) return '';
                var dv = new DataView(pkt.buffer, pkt.byteOffset, pkt.byteLength);
                var vendorLen = dv.getUint32(p0, true);
                p0 += 4 + vendorLen;
                if (p0 + 4 > pkt.length) return '';
                var commentCnt = dv.getUint32(p0, true);
                p0 += 4;
                for (var c = 0; c < commentCnt; c++) {
                    if (p0 + 4 > pkt.length) break;
                    var clen = dv.getUint32(p0, true);
                    p0 += 4;
                    if (p0 + clen > pkt.length) break;
                    var raw = pkt.slice(p0, p0 + clen);
                    p0 += clen;
                    var str = '';
                    if (td) str = td.decode(raw); else str = readStrFromBytes(raw);
                    if (str.indexOf('METADATA_BLOCK_PICTURE=') === 0) {
                        var b64 = str.slice('METADATA_BLOCK_PICTURE='.length);
                        try {
                            var bin = atob(b64);
                            var bytes = new Uint8Array(bin.length);
                            for (var bi = 0; bi < bin.length; bi++) bytes[bi] = bin.charCodeAt(bi) & 0xff;
                            if (bytes.length < 32) return '';
                            var dv2 = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength);
                            var pp = 0;
                            pp += 4;
                            var mimeLen = dv2.getUint32(pp, false);
                            pp += 4;
                            if (pp + mimeLen > bytes.length) return '';
                            var mime = '';
                            for (var mi = 0; mi < mimeLen; mi++) mime += String.fromCharCode(bytes[pp + mi]);
                            pp += mimeLen;
                            var descLen = dv2.getUint32(pp, false);
                            pp += 4 + descLen;
                            pp += 16;
                            if (pp + 4 > bytes.length) return '';
                            var imgLen = dv2.getUint32(pp, false);
                            pp += 4;
                            if (pp + imgLen > bytes.length) return '';
                            var imgBytes = bytes.slice(pp, pp + imgLen);
                            if (!imgBytes.length) return '';
                            if (!mime) mime = detectImageMime(imgBytes, 'image/jpeg');
                            return makeBlobUrl(imgBytes, mime);
                        } catch (e) {
                            return '';
                        }
                    }
                }
                return '';
            };
            var parseMp4Covr = function() {
                if (u8.length < 12) return '';
                var dv = new DataView(u8.buffer, u8.byteOffset, u8.byteLength);
                var off = 0;
                var scanLimit = u8.length - 8;
                var best = '';
                var findAtom = function(type) {
                    var o = 0;
                    while (o + 8 <= u8.length) {
                        var size = dv.getUint32(o, false);
                        if (size < 8) break;
                        var t = String.fromCharCode(u8[o + 4], u8[o + 5], u8[o + 6], u8[o + 7]);
                        if (t === type) return o;
                        o += size;
                    }
                    return -1;
                };
                var ftypOff = findAtom('ftyp');
                if (ftypOff !== 0) return '';
                while (off + 8 <= scanLimit) {
                    var size = dv.getUint32(off, false);
                    if (!size || size < 8) break;
                    var type = String.fromCharCode(u8[off + 4], u8[off + 5], u8[off + 6], u8[off + 7]);
                    if (type === 'covr') {
                        var covrEnd = Math.min(u8.length, off + size);
                        var p = off + 8;
                        while (p + 16 <= covrEnd) {
                            var s2 = dv.getUint32(p, false);
                            if (!s2 || s2 < 16) break;
                            var t2 = String.fromCharCode(u8[p + 4], u8[p + 5], u8[p + 6], u8[p + 7]);
                            if (t2 === 'data') {
                                var dataStart = p + 16;
                                var dataEnd = Math.min(covrEnd, p + s2);
                                if (dataEnd > dataStart) {
                                    var imgBytes = u8.slice(dataStart, dataEnd);
                                    var mime = detectImageMime(imgBytes, '');
                                    if (mime) return makeBlobUrl(imgBytes, mime);
                                }
                            }
                            p += s2;
                        }
                    }
                    off += size;
                }
                return best;
            };

            if (u8[0] === 0x49 && u8[1] === 0x44 && u8[2] === 0x33) {
                var ver = u8[3] || 0;
                var tagSize = ((u8[6] & 0x7f) << 21) | ((u8[7] & 0x7f) << 14) | ((u8[8] & 0x7f) << 7) | (u8[9] & 0x7f);
                var end = 10 + tagSize;
                if (end > u8.length) end = u8.length;
                var off = 10;
                while (off + 10 <= end) {
                    var id = String.fromCharCode(u8[off], u8[off + 1], u8[off + 2], u8[off + 3]);
                    if (!id || id === '\u0000\u0000\u0000\u0000') break;
                    var size = 0;
                    if (ver >= 4) {
                        size = ((u8[off + 4] & 0x7f) << 21) | ((u8[off + 5] & 0x7f) << 14) | ((u8[off + 6] & 0x7f) << 7) | (u8[off + 7] & 0x7f);
                    } else {
                        size = (u8[off + 4] << 24) | (u8[off + 5] << 16) | (u8[off + 6] << 8) | u8[off + 7];
                        if (size < 0) size = 0;
                    }
                    if (!size) break;
                    var frameStart = off + 10;
                    var frameEnd = frameStart + size;
                    if (frameEnd > u8.length) break;
                    if (id === 'APIC') {
                        var p = frameStart;
                        var enc = u8[p] || 0;
                        p += 1;
                        var mimeEnd = -1;
                        for (var i = p; i < frameEnd; i++) {
                            if (u8[i] === 0) { mimeEnd = i; break; }
                        }
                        if (mimeEnd < 0) return '';
                        var mime = '';
                        for (var j = p; j < mimeEnd; j++) mime += String.fromCharCode(u8[j]);
                        p = mimeEnd + 1;
                        p += 1;
                        var descEnd = -1;
                        if (enc === 1 || enc === 2) {
                            for (var k = p; k + 1 < frameEnd; k++) {
                                if (u8[k] === 0 && u8[k + 1] === 0) { descEnd = k; break; }
                            }
                            if (descEnd >= 0) p = descEnd + 2;
                        } else {
                            for (var k2 = p; k2 < frameEnd; k2++) {
                                if (u8[k2] === 0) { descEnd = k2; break; }
                            }
                            if (descEnd >= 0) p = descEnd + 1;
                        }
                        if (p >= frameEnd) return '';
                        var imgBytes = u8.slice(p, frameEnd);
                        if (!imgBytes.length) return '';
                        if (!mime) mime = detectImageMime(imgBytes, 'image/jpeg');
                        return makeBlobUrl(imgBytes, mime);
                    }
                    off = frameEnd;
                }

                var sigOff = findFlacSig(10 + tagSize);
                if (sigOff >= 0) return parseFlacPicture(sigOff);
                return '';
            }

            if (u8[0] === 0x66 && u8[1] === 0x4c && u8[2] === 0x61 && u8[3] === 0x43) return parseFlacPicture(0);
            if (u8[0] === 0x4f && u8[1] === 0x67 && u8[2] === 0x67 && u8[3] === 0x53) return parseOggPicture();
            if (u8[0] === 0x00 && u8[1] === 0x00 && u8[2] === 0x00 && u8[3] !== 0x00 && u8.length >= 12 && String.fromCharCode(u8[4], u8[5], u8[6], u8[7]) === 'ftyp') return parseMp4Covr();
            if (readStr(0, 4) === 'RIFF' && readStr(8, 4) === 'WAVE') return '';
            return '';
        }).catch(function() {
            return '';
        }).finally(function() {
            delete requestPromiseMap[cleanSrc];
        });

        requestPromiseMap[cleanSrc] = task;
        return task;
    }

    return {
        extractAudioCover: extractAudioCover
    };
})();

window.extractAudioCover = function(src) {
    return window.AudioCoverShared.extractAudioCover(src);
};
</script>
HTML;
    }
}
