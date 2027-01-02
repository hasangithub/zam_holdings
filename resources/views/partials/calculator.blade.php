{{--
    Reusable calculator (needs jQuery + Bootstrap 4 from the layout).

    1. Add @include('partials.calculator') once in the page.
    2. Put a button beside any input, inside the same .input-group:
       <button type="button" class="btn btn-outline-primary calc-btn"><i class="fas fa-calculator"></i></button>
       Or point to an input anywhere: <button type="button" class="calc-btn" data-calc-target="#my_input">
--}}
@once
<div class="modal fade" id="calculatorModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title text-white"><i class="fas fa-calculator mr-1"></i> Calculator</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <label for="calculatorInput">Enter calculation</label>
                <input type="text" id="calculatorInput" class="form-control" placeholder="100 + 25" autocomplete="off">
                <label for="calculatorResult" class="mt-3">Result</label>
                <input type="text" id="calculatorResult" class="form-control" readonly>
                <small class="text-muted d-block mt-2">Supported: +, -, *, / and brackets.</small>
                <div id="calculatorError" class="text-danger small mt-2"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success btn-sm" id="calculatorInsert">
                    <i class="fas fa-check mr-1"></i> Insert
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    'use strict';

    const modal = $('#calculatorModal');
    const input = document.getElementById('calculatorInput');
    const output = document.getElementById('calculatorResult');
    const error = document.getElementById('calculatorError');
    let target = null;

    // Decimal places follow the target's step (0.001 = 3, 0.01 = 2)
    function decimals() {
        const step = target ? String(target.step) : '';
        return step.includes('.') ? step.split('.')[1].length : 2;
    }

    // Safe arithmetic, no eval()
    function evaluate(expression) {
        const text = expression.replace(/\s+/g, '');
        const tokens = text.match(/\d*\.?\d+|[()+*/-]/g);

        if (!tokens || tokens.join('') !== text) throw new Error('Invalid calculation');

        let i = 0;

        function sum() {
            let value = product();
            while (tokens[i] === '+' || tokens[i] === '-') {
                value = tokens[i++] === '+' ? value + product() : value - product();
            }
            return value;
        }

        function product() {
            let value = factor();
            while (tokens[i] === '*' || tokens[i] === '/') {
                const operator = tokens[i++];
                const right = factor();
                if (operator === '/' && right === 0) throw new Error('Cannot divide by zero');
                value = operator === '*' ? value * right : value / right;
            }
            return value;
        }

        function factor() {
            const token = tokens[i++];
            if (token === '+') return factor();
            if (token === '-') return -factor();
            if (token === '(') {
                const value = sum();
                if (tokens[i++] !== ')') throw new Error('Missing closing bracket');
                return value;
            }
            const number = Number(token);
            if (!Number.isFinite(number)) throw new Error('Invalid calculation');
            return number;
        }

        const result = sum();

        if (i !== tokens.length || !Number.isFinite(result)) throw new Error('Invalid calculation');

        return result;
    }

    // One listener for all buttons, including rows added later
    document.addEventListener('click', function (event) {
        const button = event.target.closest('.calc-btn');

        if (!button) return;

        target = button.dataset.calcTarget
            ? document.querySelector(button.dataset.calcTarget)
            : button.closest('.input-group').querySelector('input');

        input.value = target.value || '';
        output.value = target.value || '';
        error.textContent = '';
        modal.modal('show');
    });

    modal.on('shown.bs.modal', function () {
        input.focus();
        input.select();
    });

    input.addEventListener('input', function () {
        error.textContent = '';
        try {
            output.value = input.value.trim() ? evaluate(input.value).toFixed(decimals()) : '';
        } catch (e) {
            output.value = '';
            error.textContent = e.message;
        }
    });

    function insert() {
        try {
            if (!target) return;

            const result = Number(evaluate(input.value).toFixed(decimals()));

            if (result < 0) throw new Error('Value cannot be negative');
            if (target.max !== '' && result > Number(target.max)) {
                throw new Error('Value cannot exceed ' + target.max);
            }

            target.value = result.toFixed(decimals());
            target.dispatchEvent(new Event('input', { bubbles: true })); // updates totals
            modal.modal('hide');
        } catch (e) {
            error.textContent = e.message;
        }
    }

    document.getElementById('calculatorInsert').addEventListener('click', insert);

    input.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            insert();
        }
    });
})();
</script>
@endpush
@endonce