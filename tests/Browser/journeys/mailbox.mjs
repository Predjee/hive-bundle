import { createServer } from 'node:net';

const PORT = Number(process.env.HIVE_BROWSER_SMTP_PORT ?? 8025);

/** Every mail the host sent since the tests started: `{ to, subject, text, html }`. */
const mails = [];

const decoded = (part) => {
  const [head, ...rest] = part.split(/\r?\n\r?\n/);
  const body = rest.join('\n\n');
  if (/transfer-encoding: *base64/i.test(head)) {
    return Buffer.from(body, 'base64').toString('utf8');
  }
  if (/transfer-encoding: *quoted-printable/i.test(head)) {
    const bytes = body.replace(/=\r?\n/g, '').replace(/=([0-9A-F]{2})/gi, (match, hex) => String.fromCharCode(parseInt(hex, 16)));

    return Buffer.from(bytes, 'latin1').toString('utf8');
  }

  return body;
};

const word = (value) => value.replace(/\r?\n\s+/g, ' ')
  .replace(/\?=\s+=\?/g, '?==?')
  .replace(/=\?utf-8\?q\?(.*?)\?=/gi, (match, text) => Buffer.from(text.replace(/_/g, ' ').replace(/=([0-9A-F]{2})/gi, (all, hex) => String.fromCharCode(parseInt(hex, 16))), 'latin1').toString('utf8'))
  .replace(/=\?utf-8\?b\?(.*?)\?=/gi, (match, text) => Buffer.from(text, 'base64').toString('utf8'));

function parsed(raw) {
  const header = (name) => word(new RegExp(`^${name}: ((?:.*)(?:\\r?\\n[ \\t].*)*)`, 'im').exec(raw)?.[1] ?? '');
  const boundaries = [...raw.matchAll(/boundary="?([^"\s;]+)"?/g)].map((match) => match[1]);
  const parts = boundaries.reduce((all, boundary) => all.flatMap((part) => part.split(`--${boundary}`)), [raw]);
  const body = (type) => {
    const part = parts.find((one) => new RegExp(`^\\s*(?:[\\w-]+:.*\\r?\\n(?:[ \\t].*\\r?\\n)*)*content-type: *${type}`, 'i').test(one) && !/content-disposition: *attachment/i.test(one));

    return part ? decoded(part.replace(/^\s+/, '')) : '';
  };

  return { to: header('to'), subject: header('subject'), text: body('text/plain'), html: body('text/html') };
}

/** A mail server that only listens: the host sends to `smtp://127.0.0.1:8025`. */
function serve() {
  const server = createServer((socket) => {
    let data = null;
    let buffer = '';
    socket.setEncoding('latin1');
    socket.on('error', () => {});
    socket.write('220 hive\r\n');
    socket.on('data', (chunk) => {
      buffer += chunk;
      for (let end = buffer.indexOf('\r\n'); end !== -1; end = buffer.indexOf('\r\n')) {
        const line = buffer.slice(0, end);
        buffer = buffer.slice(end + 2);
        if (data !== null) {
          if (line === '.') {
            mails.push(parsed(data.join('\r\n')));
            data = null;
            socket.write('250 ok\r\n');
          } else {
            data.push(line.replace(/^\.\./, '.'));
          }
        } else if (/^data/i.test(line)) {
          data = [];
          socket.write('354 go\r\n');
        } else if (/^quit/i.test(line)) {
          socket.end('221 bye\r\n');
        } else {
          socket.write('250 ok\r\n');
        }
      }
    });
  });

  return new Promise((resolve, reject) => {
    server.once('error', reject);
    server.listen(PORT, '127.0.0.1', () => resolve(server));
  });
}

let server = null;

export async function openMailbox() {
  server ??= await serve();
}

export function closeMailbox() {
  server?.close();
  server = null;
}

/** The latest mail to this address with this subject; the queue may take a moment. */
export async function mailTo(address, subject, seconds = 20) {
  for (const until = Date.now() + seconds * 1000; Date.now() < until;) {
    const mail = mails.findLast((one) => one.to.includes(address) && subject.test(one.subject));
    if (mail) {
      return mail;
    }
    await new Promise((resolve) => { setTimeout(resolve, 200); });
  }
  throw new Error(`No mail to ${address} with ${subject}. There came: ${mails.map((mail) => `${mail.to}: ${mail.subject}`).join(' | ') || 'nothing. Does the host send to smtp://127.0.0.1:8025, and does it handle its queue?'}`);
}
