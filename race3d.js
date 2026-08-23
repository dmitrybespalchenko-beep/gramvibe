// ============================================================
// GramVibe Racing — Псевдо-3D движок (исправленный)
// ============================================================
class Pseudo3DRace {
    constructor(canvas) {
        this.canvas = canvas;
        this.ctx = canvas.getContext('2d');
        
        // Параметры трассы
        this.segmentLength = 200;
        this.rumbleLength = 3;
        this.roadWidth = 2000;
        this.lanes = 3;
        this.fieldOfView = 100;
        this.cameraHeight = 1000;
        this.cameraDepth = 0;
        this.drawDistance = 300;
        
        // Состояние гонки
        this.segments = [];
        this.playerX = 0;
        this.playerZ = 0;
        this.speed = 0;
        this.maxSpeed = 12000;
        this.accel = 30;
        this.breaking = -80;
        this.decel = -15;
        this.offRoadDecel = -50;
        this.offRoadLimit = 2000;
        this.centrifugal = 0.3;
        
        // Соперники
        this.cars = [];
        this.totalCars = 5;
        
        // Управление
        this.keys = { left: false, right: false, up: false, down: false, nitro: false };
        this.touchControls = { left: false, right: false, up: false, down: false, nitro: false };
        
        // Состояние
        this.running = false;
        this.finished = false;
        this.finishLine = 0;
        this.onFinish = null;
        this.nitroActive = false;
        this.nitroTimer = 0;
        this.nitroDuration = 2000;
        
        // Время
        this.lastTime = 0;
        
        this.width = 0;
        this.height = 0;
        
        this.buildTrack();
        this.setupControls();
    }
    
    resize() {
        const rect = this.canvas.parentElement.getBoundingClientRect();
        this.width = rect.width;
        this.height = rect.height;
        if (this.width < 100) this.width = 400;
        if (this.height < 100) this.height = 300;
        this.canvas.width = this.width;
        this.canvas.height = this.height;
        this.cameraDepth = 1 / Math.tan((this.fieldOfView / 2) * Math.PI / 180);
    }
    
    buildTrack() {
        this.segments = [];
        const trackLength = 3000;
        
        for (let n = 0; n < trackLength; n++) {
            const curve = this.getCurve(n, trackLength);
            this.segments.push({
                index: n,
                p1: { world: { x: 0, y: 0, z: n * this.segmentLength }, camera: {}, screen: {} },
                p2: { world: { x: 0, y: 0, z: (n + 1) * this.segmentLength }, camera: {}, screen: {} },
                curve: curve,
                color: Math.floor(n / this.rumbleLength) % 2 ? 
                    { road: '#333', grass: '#0a5c0a', rumble: '#fff', lane: '#fff' } :
                    { road: '#2a2a2a', grass: '#084a08', rumble: '#c00', lane: 'transparent' }
            });
        }
        
        this.finishLine = (trackLength - 100) * this.segmentLength;
        
        // Создаём соперников
        this.cars = [];
        for (let i = 0; i < this.totalCars; i++) {
            this.cars.push({
                offset: -0.5 + Math.random(),
                z: (500 + i * 400) * this.segmentLength,
                speed: 6000 + Math.random() * 3000,
                color: ['#e74c3c', '#3498db', '#f39c12', '#9b59b6', '#1abc9c'][i % 5],
                width: 300,
                height: 200
            });
        }
    }
    
    getCurve(n, total) {
        const section = Math.floor(n / 200) % 8;
        if (section === 1) return 2;
        if (section === 3) return -3;
        if (section === 5) return 4;
        if (section === 7) return -2;
        return 0;
    }
    
    setupControls() {
        window.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft' || e.key === 'a' || e.key === 'A' || e.key === 'ф') this.keys.left = true;
            if (e.key === 'ArrowRight' || e.key === 'd' || e.key === 'D' || e.key === 'в') this.keys.right = true;
            if (e.key === 'ArrowUp' || e.key === 'w' || e.key === 'W' || e.key === 'ц') this.keys.up = true;
            if (e.key === 'ArrowDown' || e.key === 's' || e.key === 'S' || e.key === 'ы') this.keys.down = true;
            if (e.key === ' ' || e.key === 'Shift') this.keys.nitro = true;
        });
        window.addEventListener('keyup', (e) => {
            if (e.key === 'ArrowLeft' || e.key === 'a' || e.key === 'A' || e.key === 'ф') this.keys.left = false;
            if (e.key === 'ArrowRight' || e.key === 'd' || e.key === 'D' || e.key === 'в') this.keys.right = false;
            if (e.key === 'ArrowUp' || e.key === 'w' || e.key === 'W' || e.key === 'ц') this.keys.up = false;
            if (e.key === 'ArrowDown' || e.key === 's' || e.key === 'S' || e.key === 'ы') this.keys.down = false;
            if (e.key === ' ' || e.key === 'Shift') this.keys.nitro = false;
        });
    }
    
    setTouchControl(name, active) {
        this.touchControls[name] = active;
    }
    
    activateNitro() {
        if (this.nitroActive) return;
        this.nitroActive = true;
        this.nitroTimer = this.nitroDuration;
        this.speed = Math.min(this.maxSpeed * 1.3, this.speed + 3000);
    }
    
    start() {
        this.playerX = 0;
        this.playerZ = 0;
        this.speed = 0;
        this.finished = false;
        this.running = true;
        
        setTimeout(() => {
            this.resize();
            this.lastTime = performance.now();
            this.loop(this.lastTime);
        }, 100);
    }
    
    stop() {
        this.running = false;
    }
    
    loop(time) {
        if (!this.running) return;
        const dt = Math.min(33, time - this.lastTime);
        this.lastTime = time;
        
        this.update(dt);
        this.render();
        
        requestAnimationFrame((t) => this.loop(t));
    }
    
    update(dt) {
        if (this.finished) return;
        
        const dtSec = dt / 1000;
        const playerSegment = this.findSegment(this.playerZ);
        const speedPercent = this.speed / this.maxSpeed;
        
        const left = this.keys.left || this.touchControls.left;
        const right = this.keys.right || this.touchControls.right;
        const up = this.keys.up || this.touchControls.up;
        const down = this.keys.down || this.touchControls.down;
        const nitro = this.keys.nitro || this.touchControls.nitro;
        
        if (nitro && !this.nitroActive) {
            this.activateNitro();
        }
        if (this.nitroActive) {
            this.nitroTimer -= dt;
            if (this.nitroTimer <= 0) this.nitroActive = false;
        }
        
        if (up) this.speed += this.accel * dtSec * 60;
        else if (down) this.speed += this.breaking * dtSec * 60;
        else this.speed += this.decel * dtSec * 60;
        
        if (left) this.playerX -= 0.03 * dtSec * 60 * (speedPercent + 0.2);
        if (right) this.playerX += 0.03 * dtSec * 60 * (speedPercent + 0.2);
        
        this.playerX -= (playerSegment.curve * speedPercent * this.centrifugal * dtSec * 60);
        
        if (Math.abs(this.playerX) > 1) {
            if (this.speed > this.offRoadLimit) {
                this.speed += this.offRoadDecel * dtSec * 60;
            }
            this.playerX = Math.max(-2, Math.min(2, this.playerX));
        }
        
        const currentMax = this.nitroActive ? this.maxSpeed * 1.3 : this.maxSpeed;
        this.speed = Math.max(0, Math.min(currentMax, this.speed));
        
        this.playerZ += this.speed * dtSec;
        
        for (const car of this.cars) {
            car.z += car.speed * dtSec;
            if (car.z > this.finishLine + 10000) {
                car.z = -10000;
            }
        }
        
        for (const car of this.cars) {
            const carW = 0.3;
            if (Math.abs(car.z - this.playerZ) < this.segmentLength * 2 &&
                Math.abs(car.offset - this.playerX) < carW) {
                this.speed *= 0.5;
                this.playerX += (this.playerX > car.offset ? 0.1 : -0.1);
            }
        }
        
        if (this.playerZ >= this.finishLine && !this.finished) {
            this.finished = true;
            this.running = false;
            if (this.onFinish) this.onFinish();
        }
    }
    
    findSegment(z) {
        const idx = Math.floor(z / this.segmentLength) % this.segments.length;
        return this.segments[idx < 0 ? idx + this.segments.length : idx];
    }
    
    project(p, cameraX, cameraY, cameraZ) {
        p.camera.x = (p.world.x || 0) - cameraX;
        p.camera.y = (p.world.y || 0) - cameraY;
        p.camera.z = (p.world.z || 0) - cameraZ;
        p.screen.scale = this.cameraDepth / p.camera.z;
        p.screen.x = Math.round(this.width / 2 + p.screen.scale * p.camera.x * this.width / 2);
        p.screen.y = Math.round(this.height / 2 - p.screen.scale * p.camera.y * this.height / 2);
        p.screen.w = Math.round(p.screen.scale * this.roadWidth * this.width / 2);
    }
    
    render() {
        const ctx = this.ctx;
        if (!ctx) return;
        
        const baseSegment = this.findSegment(this.playerZ);
        const basePercent = (this.playerZ % this.segmentLength) / this.segmentLength;
        const playerY = 0;
        
        // Небо
        const skyGrad = ctx.createLinearGradient(0, 0, 0, this.height / 2);
        skyGrad.addColorStop(0, '#1a0a3e');
        skyGrad.addColorStop(0.5, '#6d5dfc');
        skyGrad.addColorStop(1, '#ff6b9d');
        ctx.fillStyle = skyGrad;
        ctx.fillRect(0, 0, this.width, this.height / 2);
        
        // Солнце
        ctx.fillStyle = '#ffd700';
        ctx.beginPath();
        ctx.arc(this.width * 0.7, this.height * 0.3, 40, 0, Math.PI * 2);
        ctx.fill();
        
        // Горы
        ctx.fillStyle = '#2a1a4e';
        ctx.beginPath();
        ctx.moveTo(0, this.height / 2);
        for (let i = 0; i <= this.width; i += 40) {
            const h = Math.sin(i * 0.02) * 30 + Math.sin(i * 0.05) * 20;
            ctx.lineTo(i, this.height / 2 - 40 - h);
        }
        ctx.lineTo(this.width, this.height / 2);
        ctx.closePath();
        ctx.fill();
        
        // Земля
        ctx.fillStyle = '#0a5c0a';
        ctx.fillRect(0, this.height / 2, this.width, this.height / 2);
        
        // Дорога (исправлено — убрано дублирование переменных x и dx)
        let maxy = this.height;
        let x = 0;
        let dx = -(baseSegment.curve * basePercent);
        
        for (let n = 0; n < this.drawDistance; n++) {
            const segment = this.segments[(baseSegment.index + n) % this.segments.length];
            const looped = segment.index < baseSegment.index;
            const camZ = this.playerZ - (looped ? this.segments.length * this.segmentLength : 0);
            
            this.project(segment.p1, this.playerX * this.roadWidth - x, playerY + this.cameraHeight, camZ);
            this.project(segment.p2, this.playerX * this.roadWidth - x - dx, playerY + this.cameraHeight, camZ);
            
            x += dx;
            dx += segment.curve;
            
            if (segment.p1.camera.z <= this.cameraDepth || 
                segment.p2.screen.y >= maxy || 
                segment.p2.screen.y >= segment.p1.screen.y) continue;
            
            this.renderSegment(
                segment.p1.screen.x, segment.p1.screen.y, segment.p1.screen.w,
                segment.p2.screen.x, segment.p2.screen.y, segment.p2.screen.w,
                segment.color
            );
            maxy = segment.p1.screen.y;
        }
        
        // Соперники
        const visibleCars = this.cars
            .filter(c => {
                const dz = c.z - this.playerZ;
                return dz > 0 && dz < this.drawDistance * this.segmentLength;
            })
            .sort((a, b) => b.z - a.z);
        
        for (const car of visibleCars) {
            this.renderCar(car);
        }
        
        // HUD
        this.renderHUD();
    }
    
    renderSegment(x1, y1, w1, x2, y2, w2, color) {
        const ctx = this.ctx;
        
        ctx.fillStyle = color.grass;
        ctx.fillRect(0, y2, this.width, y1 - y2);
        
        const r1 = w1 / 6;
        const r2 = w2 / 6;
        ctx.fillStyle = color.rumble;
        this.drawPoly(x1 - w1 - r1, y1, x1 - w1, y1, x2 - w2, y2, x2 - w2 - r2, y2);
        this.drawPoly(x1 + w1 + r1, y1, x1 + w1, y1, x2 + w2, y2, x2 + w2 + r2, y2);
        
        ctx.fillStyle = color.road;
        this.drawPoly(x1 - w1, y1, x1 + w1, y1, x2 + w2, y2, x2 - w2, y2);
        
        if (color.lane !== 'transparent') {
            const l1 = w1 / 30;
            const l2 = w2 / 30;
            const laneW1 = w1 * 2 / this.lanes;
            const laneW2 = w2 * 2 / this.lanes;
            ctx.fillStyle = color.lane;
            for (let lane = 1; lane < this.lanes; lane++) {
                const lx1 = x1 - w1 + laneW1 * lane - l1;
                const lx2 = x2 - w2 + laneW2 * lane - l2;
                this.drawPoly(lx1, y1, lx1 + l1 * 2, y1, lx2 + l2 * 2, y2, lx2, y2);
            }
        }
    }
    
    drawPoly(x1, y1, x2, y2, x3, y3, x4, y4) {
        const ctx = this.ctx;
        ctx.beginPath();
        ctx.moveTo(x1, y1);
        ctx.lineTo(x2, y2);
        ctx.lineTo(x3, y3);
        ctx.lineTo(x4, y4);
        ctx.closePath();
        ctx.fill();
    }
    
    renderCar(car) {
        const ctx = this.ctx;
        const dz = car.z - this.playerZ;
        const scale = this.cameraDepth / dz * 2;
        const screenX = this.width / 2 + (car.offset - this.playerX) * this.roadWidth * scale * this.width / 2;
        const screenY = this.height / 2 + this.cameraHeight * scale * this.height / 2;
        const carW = car.width * scale * 200;
        const carH = car.height * scale * 200;
        
        if (carW < 5) return;
        
        ctx.fillStyle = 'rgba(0,0,0,0.4)';
        ctx.beginPath();
        ctx.ellipse(screenX, screenY + carH * 0.1, carW * 0.6, carH * 0.15, 0, 0, Math.PI * 2);
        ctx.fill();
        
        ctx.fillStyle = car.color;
        ctx.fillRect(screenX - carW / 2, screenY - carH, carW, carH * 0.7);
        
        ctx.fillStyle = this.shadeColor(car.color, -30);
        ctx.fillRect(screenX - carW * 0.35, screenY - carH * 1.3, carW * 0.7, carH * 0.4);
        
        ctx.fillStyle = '#222';
        ctx.fillRect(screenX - carW * 0.3, screenY - carH * 1.25, carW * 0.6, carH * 0.3);
        
        ctx.fillStyle = '#111';
        ctx.fillRect(screenX - carW * 0.55, screenY - carH * 0.3, carW * 0.2, carH * 0.3);
        ctx.fillRect(screenX + carW * 0.35, screenY - carH * 0.3, carW * 0.2, carH * 0.3);
    }
    
    shadeColor(color, percent) {
        const num = parseInt(color.replace('#', ''), 16);
        const r = Math.min(255, Math.max(0, (num >> 16) + percent));
        const g = Math.min(255, Math.max(0, ((num >> 8) & 0x00FF) + percent));
        const b = Math.min(255, Math.max(0, (num & 0x0000FF) + percent));
        return `#${(0x1000000 + r * 0x10000 + g * 0x100 + b).toString(16).slice(1)}`;
    }
    
    renderHUD() {
        const ctx = this.ctx;
        const speedKmh = Math.floor(this.speed / 100);
        const progress = Math.min(100, (this.playerZ / this.finishLine) * 100);
        
        ctx.fillStyle = 'rgba(0,0,0,0.7)';
        ctx.fillRect(20, this.height - 100, 180, 80);
        ctx.strokeStyle = '#6d5dfc';
        ctx.lineWidth = 2;
        ctx.strokeRect(20, this.height - 100, 180, 80);
        
        ctx.fillStyle = '#fff';
        ctx.font = 'bold 36px Arial';
        ctx.textAlign = 'left';
        ctx.fillText(`${speedKmh}`, 35, this.height - 50);
        ctx.font = '16px Arial';
        ctx.fillText('км/ч', 130, this.height - 50);
        
        if (this.nitroActive) {
            ctx.fillStyle = '#f59e0b';
            ctx.font = 'bold 20px Arial';
            ctx.fillText('⚡ NITRO', 35, this.height - 70);
        }
        
        ctx.fillStyle = 'rgba(0,0,0,0.7)';
        ctx.fillRect(this.width - 220, 20, 200, 30);
        ctx.fillStyle = '#6d5dfc';
        ctx.fillRect(this.width - 220, 20, 200 * progress / 100, 30);
        ctx.strokeStyle = '#fff';
        ctx.strokeRect(this.width - 220, 20, 200, 30);
        ctx.fillStyle = '#fff';
        ctx.font = 'bold 14px Arial';
        ctx.textAlign = 'center';
        ctx.fillText(`${Math.floor(progress)}%`, this.width - 120, 40);
    }
    
    destroy() {
        this.running = false;
        this.keys = { left: false, right: false, up: false, down: false, nitro: false };
        this.touchControls = { left: false, right: false, up: false, down: false, nitro: false };
    }
}

window.Pseudo3DRace = Pseudo3DRace;