import { mkdtempSync } from 'node:fs'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { spawn } from 'node:child_process'
import { setTimeout as delay } from 'node:timers/promises'

const profile = mkdtempSync(join(tmpdir(), 'hirogawa-editor-'))
const port = 20000 + (process.pid % 10000)
const siteBase = process.env.SITE_BASE || 'http://localhost:5173'
const edge = spawn(process.env.EDGE_PATH || 'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe', [
  '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
  `--remote-debugging-port=${port}`,
  `--user-data-dir=${profile}`,
  'about:blank',
], { windowsHide: true })

try {
  let targets
  for (let attempt = 0; attempt < 50; attempt++) {
    try {
      targets = await (await fetch(`http://127.0.0.1:${port}/json`)).json()
      break
    } catch { await delay(200) }
  }
  if (!targets) throw new Error('Edge DevTools did not start')

  const page = targets.find((target) => target.type === 'page')
  const socket = new WebSocket(page.webSocketDebuggerUrl)
  await new Promise((resolve, reject) => {
    socket.addEventListener('open', resolve, { once: true })
    socket.addEventListener('error', reject, { once: true })
  })

  let nextId = 1
  const pending = new Map()
  const errors = []
  socket.addEventListener('message', (event) => {
    const message = JSON.parse(event.data)
    if (message.id) {
      pending.get(message.id)?.(message)
      pending.delete(message.id)
    } else if (message.method === 'Runtime.exceptionThrown') {
      errors.push(message.params.exceptionDetails.text)
    }
  })
  const call = (method, params = {}) => new Promise((resolve) => {
    const id = nextId++
    pending.set(id, resolve)
    socket.send(JSON.stringify({ id, method, params }))
  })
  const evaluate = async (expression) => {
    const result = await call('Runtime.evaluate', { expression, returnByValue: true })
    if (result.result?.exceptionDetails) throw new Error(result.result.exceptionDetails.text)
    return result.result?.result?.value
  }

  await call('Runtime.enable')
  await call('Page.enable')
  await call('Page.addScriptToEvaluateOnNewDocument', {
    source: `
      localStorage.setItem('hirogawa_admin_token', 'ui-check-only');
      localStorage.setItem('hirogawa_admin_username', 'ui-check');
      const realFetch = window.fetch.bind(window);
      window.fetch = (input, init) => String(input).includes('/api/admin/rights-books')
        ? Promise.resolve(new Response(JSON.stringify({
            items: [{ id: 'ui-check-book', title: '確認用', author: '', publisher: '',
              cover: '/hirogawa-logo.jpg', publisherUrl: 'https://example.com/book',
              sortOrder: 0, visible: true }],
            total: 1, page: 1, pageSize: 100,
          }), { status: 200, headers: { 'Content-Type': 'application/json' } }))
        : realFetch(input, init);
    `,
  })
  await call('Page.navigate', { url: `${siteBase}/admin` })
  await delay(6000)
  await evaluate(`Array.from(document.querySelectorAll('button[role="tab"]')).find((button) => button.textContent.includes('著作権代理書籍'))?.click()`)
  await delay(300)
  const before = await evaluate(`document.querySelectorAll('section.admin__panel table tbody tr').length`)
  await evaluate(`Array.from(document.querySelectorAll('section.admin__panel table tbody tr:first-child button')).find((button) => button.textContent === '編集')?.click()`)
  await delay(300)
  const editForm = await evaluate(`Boolean(document.querySelector('section.admin__panel form input[type="url"]'))`)
  await evaluate(`Array.from(document.querySelectorAll('section.admin__panel form button')).find((button) => button.textContent === 'キャンセル')?.click()`)
  await delay(300)
  const afterCancel = await evaluate(`document.querySelectorAll('section.admin__panel table tbody tr').length`)
  await evaluate(`Array.from(document.querySelectorAll('section.admin__panel button')).find((button) => button.textContent === '新規作成')?.click()`)
  await delay(300)
  const newForm = await evaluate(`Boolean(document.querySelector('section.admin__panel form input[type="url"]'))`)
  console.log(JSON.stringify({ before, editForm, afterCancel, newForm, errors }))
  if (!before || !editForm || !afterCancel || !newForm || errors.length) process.exitCode = 1
  socket.close()
} finally {
  edge.kill()
}
