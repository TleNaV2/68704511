<template>
  <main class="container py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <h1 class="h2 mb-1">ระบบการลางาน</h1>
        <p class="text-muted mb-0">ยื่นคำขอลาและติดตามสถานะการพิจารณา</p>
      </div>
      <span v-if="isAdmin" class="badge text-bg-primary fs-6">ผู้ดูแลระบบ</span>
    </div>

    <div v-if="pageError" class="alert alert-danger" role="alert">{{ pageError }}</div>
    <div v-if="notice" class="alert alert-success" role="status">{{ notice }}</div>

    <div class="row g-4">
      <section class="col-lg-5" aria-labelledby="leave-form-title">
        <div class="card shadow-sm h-100">
          <div class="card-body p-4">
            <h2 id="leave-form-title" class="h4 mb-3">ยื่นคำขอลา</h2>
            <form @submit.prevent="submitRequest">
              <div class="mb-3">
                <label for="employee" class="form-label">พนักงาน</label>
                <select
                  id="employee"
                  v-model="form.emp_id"
                  class="form-select"
                  required
                  :disabled="loadingEmployees || employees.length === 0 || submitting"
                  @change="loadRequests"
                >
                  <option value="" disabled>เลือกพนักงาน</option>
                  <option v-for="employee in employees" :key="employee.emp_id" :value="String(employee.emp_id)">
                    {{ employee.firstName }} {{ employee.lastName }}
                  </option>
                </select>
                <div v-if="employees.length === 0 && !loadingEmployees" class="form-text text-danger">
                  ยังไม่มีข้อมูลพนักงาน กรุณาเพิ่มพนักงานก่อน
                </div>
              </div>

              <div class="mb-3">
                <label for="leave-type" class="form-label">ประเภทการลา</label>
                <select id="leave-type" v-model="form.leave_type" class="form-select" required>
                  <option value="annual">ลาพักร้อน</option>
                  <option value="sick">ลาป่วย</option>
                  <option value="personal">ลากิจ</option>
                </select>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-sm-6">
                  <label for="start-date" class="form-label">วันที่เริ่มลา</label>
                  <input id="start-date" v-model="form.start_date" class="form-control" type="date" required>
                </div>
                <div class="col-sm-6">
                  <label for="end-date" class="form-label">วันที่สิ้นสุด</label>
                  <input
                    id="end-date"
                    v-model="form.end_date"
                    class="form-control"
                    type="date"
                    :min="form.start_date || undefined"
                    required
                  >
                </div>
              </div>

              <div class="mb-3">
                <label for="reason" class="form-label">เหตุผลการลา</label>
                <textarea
                  id="reason"
                  v-model.trim="form.reason"
                  class="form-control"
                  rows="4"
                  maxlength="2000"
                  required
                  placeholder="ระบุเหตุผลประกอบการลา"
                ></textarea>
              </div>

              <button class="btn btn-primary w-100" type="submit" :disabled="submitting || employees.length === 0">
                {{ submitting ? 'กำลังส่งคำขอ...' : 'ส่งคำขอลา' }}
              </button>
            </form>
          </div>
        </div>
      </section>

      <section class="col-lg-7" aria-labelledby="requests-title">
        <div class="card shadow-sm">
          <div class="card-body p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <h2 id="requests-title" class="h4 mb-0">{{ isAdmin ? 'คำขอลาทั้งหมด' : 'ประวัติคำขอลา' }}</h2>
              <button class="btn btn-outline-secondary btn-sm" type="button" :disabled="loadingRequests" @click="loadRequests">
                {{ loadingRequests ? 'กำลังโหลด...' : 'รีเฟรช' }}
              </button>
            </div>

            <div v-if="loadingRequests" class="text-center text-muted py-4">กำลังโหลดคำขอลา...</div>
            <div v-else-if="requests.length === 0" class="alert alert-info mb-0">
              {{ isAdmin ? 'ยังไม่มีคำขอลาในระบบ' : 'ยังไม่มีประวัติคำขอลาของพนักงานที่เลือก' }}
            </div>
            <div v-else class="table-responsive">
              <table class="table table-hover align-middle mb-0">
                <thead>
                  <tr>
                    <th v-if="isAdmin">พนักงาน</th>
                    <th>ประเภท / ช่วงวันลา</th>
                    <th>เหตุผล</th>
                    <th>สถานะ</th>
                    <th v-if="isAdmin">พิจารณา</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="request in requests" :key="request.leave_id">
                    <td v-if="isAdmin">{{ request.employee_name }}</td>
                    <td>
                      <div>{{ leaveTypeLabel(request.leave_type) }}</div>
                      <small class="text-muted">{{ formatDate(request.start_date) }} – {{ formatDate(request.end_date) }}</small>
                    </td>
                    <td class="reason-cell">{{ request.reason }}</td>
                    <td><span class="badge" :class="statusClass(request.status)">{{ statusLabel(request.status) }}</span></td>
                    <td v-if="isAdmin">
                      <div v-if="request.status === 'pending'" class="d-flex gap-1">
                        <button
                          class="btn btn-success btn-sm"
                          type="button"
                          :disabled="reviewingId === request.leave_id"
                          @click="reviewRequest(request, 'approved')"
                        >อนุมัติ</button>
                        <button
                          class="btn btn-outline-danger btn-sm"
                          type="button"
                          :disabled="reviewingId === request.leave_id"
                          @click="reviewRequest(request, 'rejected')"
                        >ไม่อนุมัติ</button>
                      </div>
                      <span v-else class="text-muted">พิจารณาแล้ว</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </section>
    </div>
  </main>
</template>

<script>
import { API_BASE, apiFetch } from '../config'

const apiBase = API_BASE.replace(/\/$/, '')

export default {
  name: 'LeaveManagement',
  data () {
    return {
      isAdmin: localStorage.getItem('adminLogin') === 'true',
      employees: [],
      requests: [],
      loadingEmployees: true,
      loadingRequests: false,
      submitting: false,
      reviewingId: null,
      pageError: '',
      notice: '',
      form: {
        emp_id: '',
        leave_type: 'annual',
        start_date: '',
        end_date: '',
        reason: ''
      }
    }
  },
  async mounted () {
    await this.loadEmployees()
    await this.loadRequests()
  },
  methods: {
    async requestJson (url, options) {
      const response = await apiFetch(url, options)
      const result = await response.json()
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'ไม่สามารถดำเนินการได้')
      }
      return result
    },
    async loadEmployees () {
      this.loadingEmployees = true
      try {
        const result = await this.requestJson(`${apiBase}/show_employee.php`)
        this.employees = result.data
        if (this.employees.length > 0) this.form.emp_id = String(this.employees[0].emp_id)
      } catch (error) {
        this.pageError = error.message || 'ไม่สามารถโหลดข้อมูลพนักงานได้'
      } finally {
        this.loadingEmployees = false
      }
    },
    async loadRequests () {
      if (!this.isAdmin && !this.form.emp_id) {
        this.requests = []
        return
      }
      this.loadingRequests = true
      this.pageError = ''
      try {
        const query = this.isAdmin ? '' : `?employee_id=${encodeURIComponent(this.form.emp_id)}`
        const result = await this.requestJson(`${apiBase}/leave.php${query}`)
        this.requests = result.data
      } catch (error) {
        this.pageError = error.message || 'ไม่สามารถโหลดคำขอลาได้'
      } finally {
        this.loadingRequests = false
      }
    },
    async submitRequest () {
      this.pageError = ''
      this.notice = ''
      this.submitting = true
      try {
        await this.requestJson(`${apiBase}/leave.php`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(this.form)
        })
        this.notice = 'ส่งคำขอลาเรียบร้อยแล้ว'
        this.form.leave_type = 'annual'
        this.form.start_date = ''
        this.form.end_date = ''
        this.form.reason = ''
        await this.loadRequests()
      } catch (error) {
        this.pageError = error.message || 'ไม่สามารถส่งคำขอลาได้'
      } finally {
        this.submitting = false
      }
    },
    async reviewRequest (request, status) {
      const action = status === 'approved' ? 'อนุมัติ' : 'ไม่อนุมัติ'
      if (!window.confirm(`ยืนยัน${action}คำขอลาของ ${request.employee_name} หรือไม่?`)) return

      this.pageError = ''
      this.notice = ''
      this.reviewingId = request.leave_id
      try {
        await this.requestJson(`${apiBase}/leave.php`, {
          method: 'PATCH',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ leave_id: request.leave_id, status })
        })
        this.notice = `บันทึกผล${action}คำขอลาเรียบร้อยแล้ว`
        await this.loadRequests()
      } catch (error) {
        this.pageError = error.message || 'ไม่สามารถบันทึกผลพิจารณาได้'
      } finally {
        this.reviewingId = null
      }
    },
    leaveTypeLabel (type) {
      return { annual: 'ลาพักร้อน', sick: 'ลาป่วย', personal: 'ลากิจ' }[type] || type
    },
    statusLabel (status) {
      return { pending: 'รอพิจารณา', approved: 'อนุมัติแล้ว', rejected: 'ไม่อนุมัติ' }[status] || status
    },
    statusClass (status) {
      return { pending: 'text-bg-warning', approved: 'text-bg-success', rejected: 'text-bg-danger' }[status] || 'text-bg-secondary'
    },
    formatDate (date) {
      if (!date) return ''
      const [year, month, day] = date.split('-')
      return `${day}/${month}/${year}`
    }
  }
}
</script>

<style scoped>
.reason-cell {
  min-width: 140px;
  max-width: 240px;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}
</style>
