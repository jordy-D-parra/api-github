import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
    vus: 1,           // 1 usuario virtual (para no saturar el servidor local)
    duration: '5s',   // durante 5 segundos
};

export default function () {
    const res = http.get('http://localhost:8000/api/repos');

    check(res, {
        'status es 200': (r) => r.status === 200,
        'devuelve JSON': (r) => r.headers['Content-Type'].includes('application/json'),
    });

    sleep(1); // espera 1 segundo entre peticiones
}