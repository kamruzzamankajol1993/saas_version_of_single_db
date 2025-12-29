<div class="modal fade" id="calculatorModal" tabindex="-1" aria-labelledby="calculatorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 320px;">
        <div class="modal-content border-0 shadow-lg" style="background-color: #222; border-radius: 20px; overflow: hidden;">
            
            <style>
                /* Calculator Specific Styles */
                .calculator {
                    padding: 15px;
                }
                .calculator-display {
                    background-color: #000;
                    color: #fff;
                    font-size: 2.5rem;
                    text-align: right;
                    padding: 15px;
                    border-radius: 10px;
                    margin-bottom: 15px;
                    font-family: 'Courier New', Courier, monospace;
                    overflow-x: auto;
                }
                .calculator-keys {
                    display: grid;
                    grid-template-columns: repeat(4, 1fr);
                    gap: 10px;
                }
                .calculator button {
                    height: 55px;
                    border-radius: 50%; /* Circular buttons like iOS */
                    border: none;
                    font-size: 1.2rem;
                    font-weight: bold;
                    cursor: pointer;
                    transition: filter 0.2s;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                .calculator button:active {
                    filter: brightness(1.2);
                }
                /* Numbers */
                .calculator button[data-key] {
                    background-color: #333;
                    color: #fff;
                }
                /* Operators (Right side) */
                .key-operator, .key-equal {
                    background-color: #ff9f0a;
                    color: #fff;
                }
                /* Top Functions (AC, +/-) */
                .key-func {
                    background-color: #a5a5a5;
                    color: #000;
                }
                /* Special formatting for Zero to span 2 cols */
                .key-zero {
                    grid-column: span 2;
                    border-radius: 30px !important; /* Pill shape for zero */
                    justify-content: flex-start !important;
                    padding-left: 25px !important;
                }
            </style>

            <div class="modal-body p-0">
                <div class="calculator">
                    <div class="calculator-display" id="calc-display">0</div>
                    
                    <div class="calculator-keys">
                        <button type="button" class="key-func" data-action="clear">AC</button>
                        <button type="button" class="key-func" data-action="toggle-sign">+/-</button>
                        <button type="button" class="key-func" data-action="percentage">%</button>
                        <button type="button" class="key-operator" data-action="divide">&divide;</button>
                        
                        <button type="button" data-key="7">7</button>
                        <button type="button" data-key="8">8</button>
                        <button type="button" data-key="9">9</button>
                        <button type="button" class="key-operator" data-action="multiply">&times;</button>
                        
                        <button type="button" data-key="4">4</button>
                        <button type="button" data-key="5">5</button>
                        <button type="button" data-key="6">6</button>
                        <button type="button" class="key-operator" data-action="subtract">-</button>
                        
                        <button type="button" data-key="1">1</button>
                        <button type="button" data-key="2">2</button>
                        <button type="button" data-key="3">3</button>
                        <button type="button" class="key-operator" data-action="add">+</button>
                        
                        <button type="button" class="key-zero" data-key="0">0</button>
                        <button type="button" data-key="." data-action="decimal">.</button>
                        <button type="button" class="key-equal" data-action="calculate">=</button>
                    </div>
                    
                    <button type="button" class="btn w-100 mt-3 fw-bold" data-bs-dismiss="modal" style="background-color: #ff3b30; color: white; border-radius: 10px;">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>