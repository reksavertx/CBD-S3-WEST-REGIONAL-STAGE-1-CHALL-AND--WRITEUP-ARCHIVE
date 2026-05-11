#!/usr/bin/env python3
from pwn import *

# ============================================================
# MT19937 Recover - untemper & state recovery
# ============================================================

def untemper(y):
    """Membalikkan tempering function dari MT19937"""
    # Reversed for y ^= (y >> 18)
    y ^= (y >> 18)
    # Reversed for y ^= (y << 15) & 0xefc60000
    y ^= (y << 15) & 0xefc60000
    
    # Reversed for y ^= (y << 7) & 0x9d2c5680
    tmp = y
    tmp = y ^ ((tmp << 7) & 0x9d2c5680)
    tmp = y ^ ((tmp << 7) & 0x9d2c5680)
    tmp = y ^ ((tmp << 7) & 0x9d2c5680)
    y = y ^ ((tmp << 7) & 0x9d2c5680)
    
    # Reversed for y ^= (y >> 11)
    tmp = y
    tmp = y ^ (tmp >> 11)
    tmp = y ^ (tmp >> 11)
    y = y ^ (tmp >> 11)
    
    return y


def recover_state(outputs):
    """Recover internal state dari 624 output getrandbits(32)"""
    mt = [untemper(x) for x in outputs]
    return mt


class MT19937:
    """Implementasi MT19937 dengan state yang sudah di-recover"""
    
    def __init__(self, mt_state, index=624):
        self.mt = mt_state[:]
        self.mti = index
    
    def twist(self):
        for i in range(624):
            y = (self.mt[i] & 0x80000000) + (self.mt[(i + 1) % 624] & 0x7fffffff)
            self.mt[i] = self.mt[(i + 397) % 624] ^ (y >> 1)
            if y & 1:
                self.mt[i] ^= 0x9908b0df
        self.mti = 0
    
    def temper(self, y):
        y ^= (y >> 11)
        y ^= (y << 7) & 0x9d2c5680
        y ^= (y << 15) & 0xefc60000
        y ^= (y >> 18)
        return y & 0xffffffff
    
    def getrandbits(self, bits=32):
        if self.mti >= 624:
            self.twist()
        y = self.mt[self.mti]
        self.mti += 1
        y = self.temper(y)
        if bits == 32:
            return y
        else:
            return y >> (32 - bits)
    
    def randbelow(self, n):
        """random.Random-style randbelow"""
        k = n.bit_length()
        r = self.getrandbits(k)
        while r >= n:
            r = self.getrandbits(k)
        return r


# ============================================================
# Exploit
# ============================================================

HOST = 'localhost'
PORT = 1337  # Sesuaikan dengan port challenge

def main():
    # Ganti dengan remote atau local
    # r = remote(HOST, PORT)
    # Untuk local:
    r = process('./chall.py')
    
    # Phase 1: Kumpulkan 624 ticket IDs
    print("[*] Phase 1: Mengumpulkan 624 ticket IDs...")
    tickets = []
    
    for i in range(624):
        # Pilih menu roulette (1)
        r.sendlineafter(b'> ', b'1')
        r.sendlineafter(b'stake: ', b'1')
        r.sendlineafter(b'number (0-36): ', b'0')
        
        # Parse ticket id
        r.recvuntil(b'ticket id: ')
        ticket_line = r.recvline().strip().decode()
        ticket = int(ticket_line, 16)
        tickets.append(ticket)
        
        if (i + 1) % 100 == 0:
            print(f"    [{i+1}/624] collected")
    
    print("[*] Semua 624 ticket terkumpul!")
    
    # Phase 2: Recover state
    print("[*] Phase 2: Merecover internal state MT19937...")
    mt_state = recover_state(tickets)
    predictor = MT19937(mt_state, index=624)  # Setelah 624 output, index = 624 (siap twist)
    
    # Kita perlu melakukan twist dulu karena setelah 624 output,
    # state akan melakukan twist untuk output ke-625
    predictor.twist()
    
    # Verifikasi: prediksi ticket ke-625 dan bandingkan
    # (kita perlu 1 putaran lagi untuk verifikasi)
    print("[*] Phase 3: Verifikasi prediksi...")
    
    # Main 1 putaran roulette untuk verifikasi
    r.sendlineafter(b'> ', b'1')
    r.sendlineafter(b'stake: ', b'1')
    r.sendlineafter(b'number (0-36): ', b'0')
    
    r.recvuntil(b'ticket id: ')
    actual_ticket = int(r.recvline().strip().decode(), 16)
    predicted_ticket = predictor.getrandbits(32)
    predicted_number = predicted_ticket % 37
    
    print(f"    Actual ticket:   {actual_ticket:08x}")
    print(f"    Predicted ticket: {predicted_ticket:08x}")
    
    if actual_ticket == predicted_ticket:
        print("[+] Prediksi berhasil! State sudah sync!")
    else:
        print("[-] Prediksi gagal. Coba lagi dengan index berbeda.")
        print("    Mencoba index=0 (setelah twist)...")
        # Coba dengan index 0 setelah twist
        predictor2 = MT19937(mt_state, index=0)
        predictor2.twist()
        predicted_ticket2 = predictor2.getrandbits(32)
        print(f"    Predicted ticket (alt): {predicted_ticket2:08x}")
        
        if actual_ticket == predicted_ticket2:
            print("[+] Berhasil dengan index alternatif!")
            predictor = predictor2
        else:
            print("[-] Masih gagal. Perlu debug lebih lanjut.")
            r.close()
            return
    
    # Phase 4: Farming - menang roulette terus sampai 50000 credits
    print("[*] Phase 4: Farming credits dengan prediksi...")
    
    balance = 0  # akan diupdate
    target = 50000
    
    round_num = 0
    while balance < target:
        # Baca balance
        r.recvuntil(b'Balance: ')
        balance = int(r.recvuntil(b' credits').split()[0])
        print(f"    Balance: {balance}")
        
        if balance >= target:
            break
        
        # Prediksi angka roulette berikutnya
        predicted_ticket = predictor.getrandbits(32)
        predicted_number = predicted_ticket % 37
        
        # Hitung stake optimal
        # Kita perlu mencapai 50000, jadi kita hitung berapa yang perlu di-stake
        needed = target - balance
        # Kalau menang, dapat stake * 36. Tapi kita harus hati-hati.
        # Strategi: all-in kalau balance masih kecil, atau sesuai kebutuhan
        if balance <= 2000:
            stake = balance  # all-in
        else:
            # Cukup stake untuk mencapai target jika menang
            stake = min(balance, (needed + 35) // 36)
            if stake < 1:
                stake = 1
        
        # Kirim tebakan
        r.sendlineafter(b'> ', b'1')
        r.sendlineafter(b'stake: ', str(stake).encode())
        r.sendlineafter(b'number (0-36): ', str(predicted_number).encode())
        
        # Baca hasil
        resp = r.recvuntil(b'> ', timeout=5)
        
        if b'jackpot hit' in resp:
            balance += stake * 35  # balance - stake + (stake*36)
            print(f"    [WIN!] Round {round_num}: tebak {predicted_number}, menang {stake*36}!")
        else:
            balance -= stake
            print(f"    [LOSE] Round {round_num}: tebak {predicted_number}, kalah...")
        
        # Update balance dari response
        if b'Balance:' in resp:
            balance_line = resp.split(b'Balance:')[1].split(b'\n')[0]
            balance = int(balance_line.split()[0])
        
        round_num += 1
    
    print(f"[*] Balance akhir: {balance}")
    
    # Phase 5: Beli flag
    print("[*] Phase 5: Membeli flag...")
    r.sendline(b'3')
    
    r.interactive()

if __name__ == '__main__':
    main()
