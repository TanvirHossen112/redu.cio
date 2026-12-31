type Particle = {
    x: number;
    y: number;
    radius: number;
    speedX: number;
    speedY: number;
    alpha: number;
    twinklePhase: number;
    twinkleSpeed: number;
};

const COLORS = ['212, 178, 106', '236, 231, 220'];

/**
 * Draw a few slowly drifting, softly glowing particles on a canvas.
 *
 * Stays still for visitors who prefer reduced motion and pauses on its own
 * while the tab is hidden, because it is driven by requestAnimationFrame.
 */
export function startParticles(canvas: HTMLCanvasElement): void {
    const context = canvas.getContext('2d');

    if (context === null) {
        return;
    }

    const prefersReducedMotion = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;
    let width = 0;
    let height = 0;
    let particles: Array<Particle & { color: string }> = [];

    const createParticle = (startAnywhere: boolean) => ({
        x: Math.random() * width,
        y: startAnywhere ? Math.random() * height : height + 10,
        radius: 0.6 + Math.random() * 1.4,
        speedX: (Math.random() - 0.5) * 0.12,
        speedY: -(0.05 + Math.random() * 0.2),
        alpha: 0.15 + Math.random() * 0.45,
        twinklePhase: Math.random() * Math.PI * 2,
        twinkleSpeed: 0.005 + Math.random() * 0.015,
        color: COLORS[Math.random() < 0.7 ? 0 : 1],
    });

    const resize = () => {
        const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);

        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = width * pixelRatio;
        canvas.height = height * pixelRatio;
        context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);

        const count = Math.round(Math.min(60, (width * height) / 22000));

        particles = Array.from({ length: count }, () => createParticle(true));
    };

    const draw = () => {
        context.clearRect(0, 0, width, height);

        for (const particle of particles) {
            const twinkle = 0.6 + 0.4 * Math.sin(particle.twinklePhase);
            const glow = particle.radius * 4;
            const gradient = context.createRadialGradient(
                particle.x,
                particle.y,
                0,
                particle.x,
                particle.y,
                glow,
            );

            gradient.addColorStop(
                0,
                `rgba(${particle.color}, ${particle.alpha * twinkle})`,
            );
            gradient.addColorStop(1, `rgba(${particle.color}, 0)`);

            context.fillStyle = gradient;
            context.beginPath();
            context.arc(particle.x, particle.y, glow, 0, Math.PI * 2);
            context.fill();
        }
    };

    const step = () => {
        for (const [index, particle] of particles.entries()) {
            particle.x += particle.speedX;
            particle.y += particle.speedY;
            particle.twinklePhase += particle.twinkleSpeed;

            if (
                particle.y < -10 ||
                particle.x < -10 ||
                particle.x > width + 10
            ) {
                particles[index] = createParticle(false);
            }
        }

        draw();
        window.requestAnimationFrame(step);
    };

    resize();
    window.addEventListener('resize', resize);

    if (prefersReducedMotion) {
        draw();

        return;
    }

    window.requestAnimationFrame(step);
}
