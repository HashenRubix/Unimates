import { useEffect, useState } from 'react'
import axios from 'axios'

export default function App() {
  const [status, setStatus] = useState('checking...')

  
  useEffect(() => {
    axios.get('/api/health')
      .then((res) => setStatus(res.data.status))
      .catch(() => setStatus('API not reachable'))
  }, [])

  return (
    <main className="min-h-screen bg-white flex flex-col items-center pt-24">
      <h1 className="font-serif text-5xl">
        <span className="text-navy">Uni</span>
        <span className="text-brand">Mates</span>
      </h1>
      <div className="mt-10 w-full max-w-md rounded-3xl bg-gray-200 p-8 text-center">
        <p className="text-xl">API status</p>
        <p className="mt-4 font-semibold">{status}</p>
      </div>
    </main>
  )
}