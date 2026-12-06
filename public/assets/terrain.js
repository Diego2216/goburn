// A malha é desenhada apenas quando a área muda de tamanho.
const canvas = document.querySelector(".terrain");
if (canvas) {
  const context = canvas.getContext("2d");
  function draw() {
    if (!context) return;
    const width = canvas.clientWidth;
    const height = canvas.clientHeight;
    const scale = Math.min(window.devicePixelRatio || 1, 2);
    canvas.width = Math.round(width * scale);
    canvas.height = Math.round(height * scale);
    context.scale(scale, scale);
    for (let row = 0; row < 94; row++) {
      const depth = row / 93;
      context.beginPath();
      for (let x = 0; x <= width + 4; x += 4) {
        const u = x / width;
        const ridge = Math.sin(u * 8 + depth * 2.1) * .07
          + Math.sin(u * 16 - depth * 3.2) * .028
          - Math.exp(-((u - .81 - depth * .13) ** 2) / .025) * .22;
        const y = height * (.66 + depth * .42 + ridge);
        if (x === 0) context.moveTo(x, y);
        else context.lineTo(x, y);
      }
      const bright = row % 32;
      context.strokeStyle = bright < 4 ? 'rgba(250,24,57,.68)' :
        'rgba(145,145,145,' + (.15 + (1 - depth) * .32) + ')';
      context.lineWidth = bright === 0 ? 1.6 : 1;
      context.stroke();
    }
  }
  let resizeFrame=0;
  const queueDraw=()=>{if(!resizeFrame)resizeFrame=requestAnimationFrame(()=>{resizeFrame=0;if(canvas.clientWidth>0&&canvas.clientHeight>0)draw()})};
  if('ResizeObserver'in window)new ResizeObserver(queueDraw).observe(canvas);else window.addEventListener('resize',queueDraw,{passive:true});
  queueDraw();
}
