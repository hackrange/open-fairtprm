<?php /*
   profile.php: Page script: the client-side QR code for two-factor setup, so the secret never leaves the browser.
   Included in place; runs in the page's scope.
*/ ?>
    <script nonce="<?php echo cspNonce(); ?>">
    // Minimal QR Code generator for TOTP provisioning URI
    // Generates QR code client-side so the TOTP secret never leaves the browser
    (function() {
        var uri = <?php echo json_encode($totpSetup['qr_url']); ?>;
        var container = document.getElementById('totp-qr-code');
        if (!container) return;

        // Use a canvas-based QR code via the provisioning URI
        // Fall back to showing the manual entry instructions if generation fails
        try {
            var img = document.createElement('img');
            img.alt = 'TOTP QR Code';
            img.style.maxWidth = '200px';
            img.style.imageRendering = 'pixelated';

            // Generate QR code as SVG data URI using simple encoding
            var qr = generateQR(uri);
            if (qr) {
                var size = qr.length;
                var scale = 4;
                var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '+(size+8)+' '+(size+8)+'" width="'+((size+8)*scale)+'" height="'+((size+8)*scale)+'">';
                svg += '<rect width="100%" height="100%" fill="white"/>';
                for (var y = 0; y < size; y++) {
                    for (var x = 0; x < size; x++) {
                        if (qr[y][x]) {
                            svg += '<rect x="'+(x+4)+'" y="'+(y+4)+'" width="1" height="1" fill="black"/>';
                        }
                    }
                }
                svg += '</svg>';
                img.src = 'data:image/svg+xml;base64,' + btoa(svg);
                container.appendChild(img);
            } else {
                throw new Error('QR generation failed');
            }
        } catch(e) {
            container.innerHTML = '<p style="color: #856404; font-size: 13px;">Unable to generate QR code. Please enter the secret key manually in your authenticator app.</p>';
        }

        // Minimal QR Code encoder (Version 1-4, Byte mode, ECC Level L)
        function generateQR(data) {
            var bytes = [];
            for (var i = 0; i < data.length; i++) {
                var c = data.charCodeAt(i);
                if (c < 128) bytes.push(c);
                else if (c < 2048) { bytes.push(192|(c>>6)); bytes.push(128|(c&63)); }
                else { bytes.push(224|(c>>12)); bytes.push(128|((c>>6)&63)); bytes.push(128|(c&63)); }
            }

            // Determine version (1-10) based on byte capacity at ECC Level L
            var caps = [0,17,32,53,78,106,134,154,192,230,271];
            var ver = 0;
            for (var v = 1; v <= 10; v++) { if (bytes.length <= caps[v]) { ver = v; break; } }
            if (ver === 0) return null;

            var size = ver * 4 + 17;
            var grid = [], reserved = [];
            for (var y = 0; y < size; y++) {
                grid[y] = [];
                reserved[y] = [];
                for (var x = 0; x < size; x++) {
                    grid[y][x] = 0;
                    reserved[y][x] = false;
                }
            }

            // Place finder patterns
            function placeFinder(cx, cy) {
                for (var dy = -3; dy <= 3; dy++) {
                    for (var dx = -3; dx <= 3; dx++) {
                        var px = cx+dx, py = cy+dy;
                        if (px<0||py<0||px>=size||py>=size) continue;
                        var v = (Math.max(Math.abs(dx),Math.abs(dy))!==2)?1:0;
                        grid[py][px] = v;
                        reserved[py][px] = true;
                    }
                }
                // Separators
                for (var i = -4; i <= 4; i++) {
                    [[cx+i,cy-4],[cx+i,cy+4],[cx-4,cy+i],[cx+4,cy+i]].forEach(function(p) {
                        if (p[0]>=0&&p[1]>=0&&p[0]<size&&p[1]<size) {
                            grid[p[1]][p[0]] = 0;
                            reserved[p[1]][p[0]] = true;
                        }
                    });
                }
            }
            placeFinder(3, 3);
            placeFinder(size-4, 3);
            placeFinder(3, size-4);

            // Timing patterns
            for (var i = 8; i < size-8; i++) {
                grid[6][i] = (i%2===0)?1:0; reserved[6][i] = true;
                grid[i][6] = (i%2===0)?1:0; reserved[i][6] = true;
            }

            // Dark module
            grid[size-8][8] = 1; reserved[size-8][8] = true;

            // Alignment patterns (version >= 2)
            if (ver >= 2) {
                var alignPos = [6, ver*4+10];
                if (ver >= 7) alignPos = [6, Math.round(ver*4/2)+8, ver*4+10];
                for (var ai = 0; ai < alignPos.length; ai++) {
                    for (var aj = 0; aj < alignPos.length; aj++) {
                        var ax = alignPos[aj], ay = alignPos[ai];
                        if (reserved[ay] && reserved[ay][ax]) continue;
                        for (var dy = -2; dy <= 2; dy++) {
                            for (var dx = -2; dx <= 2; dx++) {
                                var px = ax+dx, py = ay+dy;
                                if (px<0||py<0||px>=size||py>=size) continue;
                                var v = (Math.max(Math.abs(dx),Math.abs(dy))===2||
                                        (dx===0&&dy===0))?1:0;
                                grid[py][px] = v;
                                reserved[py][px] = true;
                            }
                        }
                    }
                }
            }

            // Reserve format info areas
            for (var i = 0; i < 9; i++) {
                if (i < size) { reserved[8][i] = true; reserved[i][8] = true; }
            }
            for (var i = 0; i < 8; i++) {
                reserved[8][size-1-i] = true;
                reserved[size-1-i][8] = true;
            }

            // Reserve version info (version >= 7)
            if (ver >= 7) {
                for (var i = 0; i < 6; i++) {
                    for (var j = 0; j < 3; j++) {
                        reserved[i][size-11+j] = true;
                        reserved[size-11+j][i] = true;
                    }
                }
            }

            // Encode data
            var totalBits = getDataCapacity(ver);
            var bits = '';
            bits += '0100'; // Byte mode indicator
            var lenBits = (ver <= 9) ? 8 : 16;
            bits += pad(bytes.length, lenBits);
            for (var i = 0; i < bytes.length; i++) bits += pad(bytes[i], 8);
            bits += '0000'.substring(0, Math.min(4, totalBits - bits.length));
            while (bits.length % 8 !== 0) bits += '0';
            var padBytes = [0xEC, 0x11];
            var pi = 0;
            while (bits.length < totalBits) {
                bits += pad(padBytes[pi % 2], 8);
                pi++;
            }

            // Convert to byte array
            var dataBytes = [];
            for (var i = 0; i < bits.length; i += 8) {
                dataBytes.push(parseInt(bits.substring(i, i+8), 2));
            }

            // Generate error correction
            var ecInfo = getECInfo(ver);
            var allCodewords = [];
            var allEC = [];
            var offset = 0;
            for (var g = 0; g < ecInfo.groups.length; g++) {
                var group = ecInfo.groups[g];
                for (var b = 0; b < group.blocks; b++) {
                    var block = dataBytes.slice(offset, offset + group.dataPerBlock);
                    offset += group.dataPerBlock;
                    allCodewords.push(block);
                    allEC.push(rsEncode(block, ecInfo.ecPerBlock));
                }
            }

            // Interleave
            var result = [];
            var maxData = 0;
            for (var i = 0; i < allCodewords.length; i++) maxData = Math.max(maxData, allCodewords[i].length);
            for (var i = 0; i < maxData; i++) {
                for (var j = 0; j < allCodewords.length; j++) {
                    if (i < allCodewords[j].length) result.push(allCodewords[j][i]);
                }
            }
            for (var i = 0; i < ecInfo.ecPerBlock; i++) {
                for (var j = 0; j < allEC.length; j++) {
                    if (i < allEC[j].length) result.push(allEC[j][i]);
                }
            }

            // Convert to bit string
            var dataBits = '';
            for (var i = 0; i < result.length; i++) dataBits += pad(result[i], 8);

            // Place data on grid
            var bitIdx = 0;
            var upward = true;
            for (var right = size-1; right >= 1; right -= 2) {
                if (right === 6) right = 5; // Skip timing column
                var rows = upward ? range(size-1, -1) : range(0, size);
                for (var ri = 0; ri < rows.length; ri++) {
                    var y = rows[ri];
                    for (var dx = 0; dx >= -1; dx--) {
                        var x = right + dx;
                        if (x < 0 || x >= size) continue;
                        if (reserved[y][x]) continue;
                        if (bitIdx < dataBits.length) {
                            grid[y][x] = parseInt(dataBits[bitIdx]);
                            bitIdx++;
                        }
                    }
                }
                upward = !upward;
            }

            // Apply mask 0 (checkerboard) and format info
            var maskedGrid = [];
            for (var y = 0; y < size; y++) {
                maskedGrid[y] = [];
                for (var x = 0; x < size; x++) {
                    if (reserved[y][x]) {
                        maskedGrid[y][x] = grid[y][x];
                    } else {
                        var mask = ((y + x) % 2 === 0) ? 1 : 0;
                        maskedGrid[y][x] = grid[y][x] ^ mask;
                    }
                }
            }

            // Place format info (ECC L = 01, mask 0 = 000, format = 01000 -> with ECC: 111011111000100)
            var formatBits = '111011111000100';
            var formatPositions1 = [[0,8],[1,8],[2,8],[3,8],[4,8],[5,8],[7,8],[8,8],[8,7],[8,5],[8,4],[8,3],[8,2],[8,1],[8,0]];
            var formatPositions2 = [[8,size-1],[8,size-2],[8,size-3],[8,size-4],[8,size-5],[8,size-6],[8,size-7],[size-8,8],[size-7,8],[size-6,8],[size-5,8],[size-4,8],[size-3,8],[size-2,8],[size-1,8]];
            for (var i = 0; i < 15; i++) {
                var bit = parseInt(formatBits[i]);
                maskedGrid[formatPositions1[i][0]][formatPositions1[i][1]] = bit;
                maskedGrid[formatPositions2[i][0]][formatPositions2[i][1]] = bit;
            }

            return maskedGrid;
        }

        function pad(num, len) {
            var s = num.toString(2);
            while (s.length < len) s = '0' + s;
            return s;
        }

        function range(start, end) {
            var arr = [];
            if (start < end) { for (var i = start; i < end; i++) arr.push(i); }
            else { for (var i = start; i >= end+1; i--) arr.push(i); }
            return arr;
        }

        function getDataCapacity(ver) {
            // Total data codewords * 8 for ECC Level L
            var caps = [0,152,272,440,640,864,1088,1248,1552,1856,2192];
            return caps[ver] || 0;
        }

        function getECInfo(ver) {
            // ECC Level L configurations
            var info = {
                1: {ecPerBlock:7, groups:[{blocks:1, dataPerBlock:19}]},
                2: {ecPerBlock:10, groups:[{blocks:1, dataPerBlock:34}]},
                3: {ecPerBlock:15, groups:[{blocks:1, dataPerBlock:55}]},
                4: {ecPerBlock:20, groups:[{blocks:1, dataPerBlock:80}]},
                5: {ecPerBlock:26, groups:[{blocks:1, dataPerBlock:108}]},
                6: {ecPerBlock:18, groups:[{blocks:2, dataPerBlock:68}]},
                7: {ecPerBlock:20, groups:[{blocks:2, dataPerBlock:78}]},
                8: {ecPerBlock:24, groups:[{blocks:2, dataPerBlock:97}]},
                9: {ecPerBlock:30, groups:[{blocks:2, dataPerBlock:116}]},
                10:{ecPerBlock:18, groups:[{blocks:2, dataPerBlock:68},{blocks:2, dataPerBlock:69}]}
            };
            return info[ver];
        }

        // Reed-Solomon error correction encoding
        function rsEncode(data, ecLen) {
            // GF(256) with primitive polynomial 0x11D
            var gfExp = new Array(512), gfLog = new Array(256);
            var x = 1;
            for (var i = 0; i < 255; i++) {
                gfExp[i] = x;
                gfLog[x] = i;
                x <<= 1;
                if (x >= 256) x ^= 0x11D;
            }
            for (var i = 255; i < 512; i++) gfExp[i] = gfExp[i - 255];

            function gfMul(a, b) {
                if (a === 0 || b === 0) return 0;
                return gfExp[gfLog[a] + gfLog[b]];
            }

            // Generate generator polynomial
            var gen = [1];
            for (var i = 0; i < ecLen; i++) {
                var newGen = new Array(gen.length + 1).fill(0);
                for (var j = 0; j < gen.length; j++) {
                    newGen[j] ^= gen[j];
                    newGen[j+1] ^= gfMul(gen[j], gfExp[i]);
                }
                gen = newGen;
            }

            // Polynomial division
            var msg = data.slice();
            for (var i = 0; i < ecLen; i++) msg.push(0);
            for (var i = 0; i < data.length; i++) {
                var coef = msg[i];
                if (coef !== 0) {
                    for (var j = 1; j < gen.length; j++) {
                        msg[i+j] ^= gfMul(gen[j], coef);
                    }
                }
            }
            return msg.slice(data.length);
        }
    })();
    </script>
